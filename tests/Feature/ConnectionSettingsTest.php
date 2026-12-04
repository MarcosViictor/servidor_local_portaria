<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateAutomationException;
use App\Gate\GateStatus;
use App\Livewire\ConnectionSettings as ConnectionSettingsComponent;
use App\Models\ConnectionSettings;
use App\Models\GateAutomationChange;
use App\Models\GateEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ConnectionSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['central.portaria_id' => 1, 'raspberry.open_path' => '/open',
            'raspberry.timeout_seconds' => 5]);
    }

    public function test_operador_nao_acessa(): void
    {
        $op = User::factory()->create(['role' => 'operator']);
        $this->actingAs($op)->get('/configuracoes')->assertForbidden();
    }

    public function test_admin_acessa(): void
    {
        $this->actingAs($this->admin())->get('/configuracoes')->assertOk();
    }

    public function test_admin_salva_host_e_central_base_url(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('raspberryHost', '192.168.0.101:8080')
            ->set('centralBaseUrl', 'https://192.168.0.100:8000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Configuração salva.');

        $this->assertDatabaseHas('connection_settings', [
            'portaria_external_id' => 1,
            'raspberry_host' => '192.168.0.101:8080',
            'central_base_url' => 'https://192.168.0.100:8000',
        ]);
    }

    public function test_campos_vem_preenchidos_com_o_valor_efetivo(): void
    {
        config(['raspberry.host' => 'env-host:8080', 'central.base_url' => 'https://env-central:8000']);
        Livewire::actingAs($this->admin());

        // Sem linha no banco → mostra o valor do .env (não em branco).
        Livewire::test(ConnectionSettingsComponent::class)
            ->assertSet('raspberryHost', 'env-host:8080')
            ->assertSet('centralBaseUrl', 'https://env-central:8000');
    }

    public function test_host_vazio_reseta_para_o_env(): void
    {
        ConnectionSettings::current()->update(['raspberry_host' => 'db:9000']);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('raspberryHost', '')
            ->set('centralBaseUrl', '')
            ->call('save')->assertHasNoErrors();

        $this->assertNull(ConnectionSettings::current()->raspberry_host);
        $this->assertNull(ConnectionSettings::current()->central_base_url);
    }

    public function test_host_invalido_da_erro(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('raspberryHost', 'sem-porta')
            ->call('save')->assertHasErrors('raspberryHost');
    }

    public function test_central_base_url_invalida_da_erro(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('centralBaseUrl', 'nao-e-url')
            ->call('save')->assertHasErrors('centralBaseUrl');
    }

    public function test_testar_conexao_online(): void
    {
        Http::fake(['*/health' => Http::response(['status' => 'ok'])]);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('raspberryHost', '192.168.0.101:8080')
            ->call('testConnection')
            ->assertSee('Pi online');

        // O teste não persiste nada.
        $this->assertSame(0, ConnectionSettings::where('raspberry_host', '192.168.0.101:8080')->count());
    }

    public function test_testar_conexao_offline(): void
    {
        Http::fake(['*/health' => Http::response('erro', 500)]);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->set('raspberryHost', '192.168.0.101:8080')
            ->call('testConnection')
            ->assertSee('inalcançável');
    }

    /** Pico com o firmware de hoje: responde, mas não informa a automação. */
    private function picoSemEstado(): FakeRaspberryGateClient
    {
        $fake = new FakeRaspberryGateClient;
        $fake->status = GateStatus::unknown();
        $this->app->instance(RaspberryGateClient::class, $fake);
        Cache::forget('gate-live-status');

        return $fake;
    }

    public function test_botao_do_rele_desativa_e_depois_habilita_pelo_pico(): void
    {
        $fake = $this->picoSemEstado();
        $fake->status = GateStatus::unknown(); // o fake passa a informar só depois do comando
        Livewire::actingAs($this->admin());

        $c = Livewire::test(ConnectionSettingsComponent::class)
            ->assertSee('Relé do portão')
            ->assertSee('Desativar relé')
            ->assertDontSee('wire:confirm', false) // a confirmação é um card da página, não o confirm() do navegador
            ->call('askDisableRelay')
            ->assertSee('Desativar o relé do portão?')
            ->call('setRelay', false)
            ->assertDontSee('Desativar o relé do portão?')
            ->assertSee('Habilitar relé')
            ->assertSee('Relé desativado');

        $c->call('setRelay', true)->assertSee('Desativar relé');

        $this->assertSame([false, true], $fake->automationCalls);
        $this->assertSame([false, true], GateAutomationChange::orderBy('id')->pluck('enabled')->all());
    }

    public function test_sem_estado_no_pico_vale_o_ultimo_comando_registrado(): void
    {
        $fake = $this->picoSemEstado();
        GateAutomationChange::create(['portaria_external_id' => 1, 'enabled' => false, 'operator' => 'Ana']);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->assertSee('Habilitar relé')
            ->assertSee('Desativado por Ana')
            ->call('setRelay', true);

        $this->assertSame([true], $fake->automationCalls);
    }

    public function test_falha_no_pico_nao_registra_e_avisa(): void
    {
        $fake = $this->picoSemEstado();
        $fake->failWith(new GateAutomationException('timeout'));
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->call('setRelay', false)
            ->assertSee('Falha ao mudar a automação do portão')
            ->assertSee('Desativar relé');

        $this->assertDatabaseCount('gate_automation_changes', 0);
    }

    public function test_cancelar_a_confirmacao_nao_manda_nada_ao_pico(): void
    {
        $fake = $this->picoSemEstado();
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->call('askDisableRelay')
            ->assertSee('Desativar o relé do portão?')
            ->call('cancelRelay')
            ->assertDontSee('Desativar o relé do portão?');

        $this->assertSame([], $fake->automationCalls);
    }

    public function test_desativar_com_a_tela_desatualizada_nao_religa_o_rele(): void
    {
        // Outra pessoa já desativou; esta tela ainda mostrava "Relé habilitado".
        $fake = $this->picoSemEstado();
        GateAutomationChange::create(['portaria_external_id' => 1, 'enabled' => false, 'operator' => 'Ana']);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)->call('setRelay', false);

        $this->assertSame([false], $fake->automationCalls);
    }

    public function test_registro_guarda_a_origem_manual(): void
    {
        $this->picoSemEstado();
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)->call('setRelay', false);

        $this->assertDatabaseHas('gate_automation_changes', ['enabled' => false, 'source' => 'manual']);
    }

    public function test_motivo_mostra_o_evento_quando_foi_o_agendamento(): void
    {
        $this->picoSemEstado();
        GateAutomationChange::create(['portaria_external_id' => 1, 'enabled' => false, 'source' => 'evento', 'operator' => 'Formatura']);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->assertSee('Desativado pelo evento Formatura')
            ->assertDontSee('Desativado por Formatura');
    }

    public function test_avisa_quando_o_pico_nao_confirmou_a_desativacao_do_evento_em_curso(): void
    {
        $this->picoSemEstado();
        $this->travelTo('2026-10-14 12:00:00');
        GateEvent::create(['external_id' => 70, 'name' => 'Formatura', 'date' => '2026-10-14',
            'start_time' => '11:00', 'end_time' => '14:00', 'synced_at' => now()]);
        Livewire::actingAs($this->admin());

        Livewire::test(ConnectionSettingsComponent::class)
            ->assertSee('Evento Formatura em curso: o Pico não confirmou a desativação do relé.');

        GateEvent::query()->update(['applied_start_at' => '2026-10-14 11:00:00']);
        Livewire::test(ConnectionSettingsComponent::class)
            ->assertDontSee('o Pico não confirmou a desativação');
    }
}
