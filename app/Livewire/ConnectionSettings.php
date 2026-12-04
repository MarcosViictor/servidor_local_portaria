<?php

namespace App\Livewire;

use App\Catalog\SyncCatalogService;
use App\Gate\Clients\HttpRaspberryGateClient;
use App\Gate\ConnectionConfig;
use App\Models\ConnectionSettings as ConnectionSettingsModel;
use App\Models\GateAutomationChange;
use App\Models\GateEvent;
use App\Models\Portaria;
use App\Models\SyncRun;
use App\Services\Access\GateAutomationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app')]
class ConnectionSettings extends Component
{
    public string $raspberryHost = '';

    public string $centralBaseUrl = '';

    public string $driver = '';   // somente exibição (read-only); vem do .env

    public ?string $portariaName = null;

    /** Prévia da carga completa enquanto o modal de sincronizar está aberto; null = fechado. */
    public ?array $syncPreview = null;

    /** Card de confirmação de "Desativar relé" aberto. */
    public bool $confirmingRelay = false;

    /** Nome de cada espelho na pergunta de remoção. */
    public const MIRROR_LABELS = [
        'gates' => 'Portarias',
        'groups' => 'Grupos de acesso',
        'vehicles' => 'Veículos',
        'staff' => 'Funcionários',
        'group_gate_links' => 'Liberações de grupo na portaria',
        'tag_group_links' => 'Tags vinculadas',
        'schedules' => 'Horários dos grupos',
        'events' => 'Eventos com o relé desativado',
    ];

    public function mount(): void
    {
        $this->ensureCanManageSettings();

        $config = ConnectionConfig::raspberry();
        $this->raspberryHost = (string) $config['host'];       // valor efetivo (banco ?: .env), pré-preenchido
        $this->driver = (string) $config['driver'];            // só exibição
        $this->centralBaseUrl = (string) ConnectionConfig::centralBaseUrl();

        $this->portariaName = Portaria::where('external_id', (int) config('central.portaria_id'))
            ->value('name');
    }

    protected function rules(): array
    {
        return [
            'raspberryHost' => ['nullable', 'string', 'regex:/^[^\s:]+:\d+$/'],
            'centralBaseUrl' => ['nullable', 'url'],
        ];
    }

    public function save(): void
    {
        $this->ensureCanManageSettings();
        $data = $this->validate();

        $s = ConnectionSettingsModel::current();
        $s->raspberry_host = $data['raspberryHost'] !== '' ? $data['raspberryHost'] : null;
        $s->central_base_url = $data['centralBaseUrl'] !== '' ? $data['centralBaseUrl'] : null;
        $s->save();

        // A leitura do Pico fica em cache (até 15s quando offline): host novo vale já na próxima consulta.
        Cache::forget(GateAutomationService::STATUS_CACHE_KEY);

        session()->flash('settings_success', 'Configuração salva.');
    }

    public function testConnection(): void
    {
        $this->ensureCanManageSettings();
        $this->validateOnly('raspberryHost');

        if ($this->raspberryHost === '') {
            session()->flash('settings_error', 'Informe o host do Pi antes de testar.');

            return;
        }

        // Testa o valor digitado, sempre por HTTP; /health não usa auth.
        $client = new HttpRaspberryGateClient(
            host: $this->raspberryHost,
            openPath: (string) config('raspberry.open_path', '/open'),
            secret: null,
            timeoutSeconds: (int) config('raspberry.timeout_seconds', 5),
        );

        $ok = $client->health();
        session()->flash(
            $ok ? 'settings_success' : 'settings_error',
            $ok ? "Pi online em {$this->raspberryHost}." : "Pi inalcançável em {$this->raspberryHost}.",
        );
    }

    /** Passo 1: consulta o servidor central e abre a pergunta, mostrando o que seria removido. */
    public function prepareSync(SyncCatalogService $service): void
    {
        $this->ensureCanManageSettings();

        try {
            $this->syncPreview = $service->preview();
        } catch (Throwable $e) {
            session()->flash('settings_error', 'Não foi possível comunicar com o servidor central: '.$e->getMessage());
        }
    }

    /** Passo 2: carga completa (portaria:sync --full); $prune = resposta da pergunta de remoção. */
    public function runSync(SyncCatalogService $service, bool $prune): void
    {
        $this->ensureCanManageSettings();
        $this->syncPreview = null;

        try {
            $run = $service->sync(full: true, confirmPrune: fn () => $prune);
        } catch (Throwable $e) {
            session()->flash('settings_error', 'Falha na sincronização: '.$e->getMessage());

            return;
        }

        $removed = array_sum($run->counts['pruned'] ?? []);
        $message = 'Sincronização concluída.'.($removed > 0 ? " {$removed} registros que não vieram do servidor central foram removidos." : '');

        // Carga completa sem grupos quase sempre é vínculo faltando no servidor central, não falha da portaria.
        if (($run->counts['groups'] ?? 0) === 0) {
            $message .= ' Atenção: o servidor central não devolveu nenhum grupo para esta portaria. Confira no servidor central se há grupos ativos vinculados a ela.';
        }

        session()->flash('settings_success', $message);
    }

    public function cancelSync(): void
    {
        $this->syncPreview = null;
    }

    public function askDisableRelay(): void
    {
        $this->ensureCanManageSettings();
        $this->confirmingRelay = true;
    }

    public function cancelRelay(): void
    {
        $this->confirmingRelay = false;
    }

    /**
     * Manda ao Pico o estado que o botão pediu ({"enabled": false|true}). Recebe o estado em vez de
     * inverter o atual: com a tela desatualizada, "Desativar" não pode virar "religar".
     */
    public function setRelay(bool $enable, GateAutomationService $automation): void
    {
        $this->ensureCanManageSettings();
        $this->confirmingRelay = false;

        $ok = $automation->set($enable, (string) auth()->user()->name, (int) config('central.portaria_id'));
        session()->flash(
            $ok ? 'settings_success' : 'settings_error',
            match (true) {
                ! $ok => 'Falha ao mudar a automação do portão no Pico. Tente novamente.',
                $enable => 'Relé habilitado no Pico.',
                default => 'Relé desativado no Pico: só o acionamento manual move o portão.',
            },
        );
    }

    public function render(GateAutomationService $automation)
    {
        $portariaId = (int) config('central.portaria_id');
        $status = $automation->status();

        return view('livewire.connection-settings', [
            'lastSync' => SyncRun::query()->latest('started_at')->first(),
            'relayEnabled' => $automation->enabled($status, $portariaId),
            'relayConfirmed' => $status->automationEnabled !== null,
            'lastRelayChange' => GateAutomationChange::latestFor($portariaId),
            'unconfirmedEvent' => GateEvent::unconfirmedActive(now()),
        ]);
    }

    private function ensureCanManageSettings(): void
    {
        abort_unless(Gate::allows('manage-settings'), 403);
    }
}
