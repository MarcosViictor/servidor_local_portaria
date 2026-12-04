<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\GateStatus;
use App\Livewire\ConnectionSettings;
use App\Livewire\GateLive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class GateLiveTest extends TestCase
{
    use RefreshDatabase;

    private function withStatus(GateStatus $status): void
    {
        $fake = new FakeRaspberryGateClient;
        $fake->status = $status;
        $this->app->instance(RaspberryGateClient::class, $fake);
        Cache::forget('gate-live-status');
        Livewire::actingAs(User::factory()->create());
    }

    public function test_exibe_tabela_com_o_estado_lido_do_pico_e_consulta_a_cada_segundo(): void
    {
        $this->withStatus(new GateStatus(gate: GateStatus::GATE_OPEN, barrier: GateStatus::BARRIER_BLOCKED, relayActive: false));

        Livewire::test(GateLive::class)
            ->assertSeeHtml('wire:poll.1s')
            ->assertSeeHtml('data-gate-state="aberto"')
            ->assertSee('Sensores e estado do portão')
            ->assertSee('Veículo no caminho')
            ->assertSee('Obstrução detectada na passagem')
            ->assertDontSee('Pico sem resposta');
    }

    public function test_pico_offline_mostra_o_aviso(): void
    {
        $this->withStatus(GateStatus::offline());

        Livewire::test(GateLive::class)
            ->assertSeeHtml('gp-pill offline')
            ->assertSee('Pico sem resposta')
            ->assertSee('Sem dados');
    }

    public function test_varias_abas_no_mesmo_segundo_fazem_uma_consulta_so(): void
    {
        $this->withStatus(new GateStatus(gate: GateStatus::GATE_CLOSED));
        Livewire::test(GateLive::class)->assertSeeHtml('data-gate-state="fechado"');

        // Mudou no Pico, mas ainda dentro do mesmo segundo: vale a leitura em cache.
        app(RaspberryGateClient::class)->status = new GateStatus(gate: GateStatus::GATE_OPEN);
        Livewire::test(GateLive::class)->assertSeeHtml('data-gate-state="fechado"');
    }

    public function test_pico_fora_do_ar_so_e_consultado_de_novo_depois_de_15s(): void
    {
        $this->withStatus(GateStatus::offline());
        Livewire::test(GateLive::class)->assertSee('Pico sem resposta');

        app(RaspberryGateClient::class)->status = new GateStatus(gate: GateStatus::GATE_OPEN);

        $this->travel(10)->seconds();
        Livewire::test(GateLive::class)->assertSee('Pico sem resposta');

        $this->travel(6)->seconds();
        Livewire::test(GateLive::class)->assertSeeHtml('data-gate-state="aberto"');
    }

    public function test_salvar_o_host_do_pi_descarta_a_leitura_em_cache(): void
    {
        $this->withStatus(GateStatus::offline());
        Livewire::test(GateLive::class)->assertSee('Pico sem resposta');
        app(RaspberryGateClient::class)->status = new GateStatus(gate: GateStatus::GATE_OPEN);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ConnectionSettings::class)
            ->set('raspberryHost', '192.168.0.50:80')
            ->call('save');

        Livewire::test(GateLive::class)->assertSeeHtml('data-gate-state="aberto"');
    }

    public function test_tela_portaria_nao_tem_o_controle_da_automacao(): void
    {
        // O controle do relé fica só na Comunicação.
        $this->withStatus(new GateStatus(automationEnabled: false));

        Livewire::test(GateLive::class)
            ->assertDontSee('Automação do portão')
            ->assertDontSee('Religar automação');
    }
}
