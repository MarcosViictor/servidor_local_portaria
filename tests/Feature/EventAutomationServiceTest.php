<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateAutomationException;
use App\Models\GateEvent;
use App\Services\Access\EventAutomationService;
use App\Services\Access\GateAutomationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EventAutomationServiceTest extends TestCase
{
    use RefreshDatabase;

    private FakeRaspberryGateClient $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $this->fake);
    }

    private function event(array $attrs = []): GateEvent
    {
        return GateEvent::create($attrs + [
            'external_id' => 70, 'name' => 'Formatura', 'date' => '2026-10-18',
            'start_time' => '18:30', 'end_time' => '23:00', 'removed' => false,
        ]);
    }

    private function tick(string $now): void
    {
        Cache::flush(); // cada minuto é uma rodada nova do scheduler
        app(EventAutomationService::class)->run(1, Carbon::parse($now));
    }

    public function test_desliga_no_inicio_e_religa_no_fim_uma_vez_cada(): void
    {
        $this->event();

        $this->tick('2026-10-18 18:29:00');
        $this->tick('2026-10-18 18:30:00');
        $this->tick('2026-10-18 18:31:00');
        $this->tick('2026-10-18 23:00:00');
        $this->tick('2026-10-18 23:01:00');

        $this->assertSame([false, true], $this->fake->automationCalls);
        $this->assertDatabaseHas('gate_automation_changes', ['enabled' => false, 'source' => 'evento', 'operator' => 'Formatura']);
    }

    public function test_evento_que_cruza_a_meia_noite_religa_no_dia_seguinte(): void
    {
        $this->event(['start_time' => '22:00', 'end_time' => '02:00']);

        $this->tick('2026-10-18 22:00:00');
        $this->tick('2026-10-19 00:00:00');
        $this->tick('2026-10-19 01:59:00');
        $this->assertSame([false], $this->fake->automationCalls);

        $this->tick('2026-10-19 02:00:00');
        $this->assertSame([false, true], $this->fake->automationCalls);
    }

    public function test_religar_manual_durante_o_evento_nao_e_desfeito(): void
    {
        $this->event();
        $this->tick('2026-10-18 18:30:00');
        app(GateAutomationService::class)->set(true, 'Ana', 1); // admin religou

        $this->tick('2026-10-18 19:00:00');

        $this->assertSame([false, true], $this->fake->automationCalls); // não desliga de novo
    }

    public function test_evento_removido_durante_a_janela_religa_na_hora(): void
    {
        $e = $this->event();
        $this->tick('2026-10-18 18:30:00');
        $e->update(['removed' => true]);

        $this->tick('2026-10-18 19:00:00');

        $this->assertSame([false, true], $this->fake->automationCalls);
    }

    public function test_evento_removido_e_restaurado_na_mesma_janela_desliga_de_novo(): void
    {
        $e = $this->event();
        $this->tick('2026-10-18 18:30:00');
        $e->update(['removed' => true]);
        $this->tick('2026-10-18 19:00:00'); // religa e encerra o desligamento
        $e->update(['removed' => false]); // vínculo restaurado no servidor central

        $this->tick('2026-10-18 19:30:00');

        $this->assertSame([false, true, false], $this->fake->automationCalls);
        $this->assertNull($e->fresh()->applied_end_at);
    }

    public function test_evento_remarcado_aplica_o_inicio_novo(): void
    {
        $e = $this->event();
        $this->tick('2026-10-18 18:30:00');
        $e->update(['start_time' => '20:00']); // remarcado para mais tarde

        $this->tick('2026-10-18 18:31:00'); // fora da janela nova: religa
        $this->tick('2026-10-18 20:00:00'); // início novo: desliga de novo

        $this->assertSame([false, true, false], $this->fake->automationCalls);
    }

    public function test_dois_eventos_sobrepostos_nao_religam_no_meio(): void
    {
        $this->event();
        $this->event(['external_id' => 71, 'name' => 'Show', 'start_time' => '22:00', 'end_time' => '23:59']);

        $this->tick('2026-10-18 18:30:00');
        $this->tick('2026-10-18 22:00:00');
        $this->tick('2026-10-18 23:00:00'); // fim da Formatura com o Show em curso
        $this->assertSame([false, false], $this->fake->automationCalls);

        $this->tick('2026-10-18 23:59:00');
        $this->assertSame([false, false, true], $this->fake->automationCalls);
    }

    public function test_falha_no_pico_tenta_de_novo_no_minuto_seguinte(): void
    {
        $this->event();
        $this->fake->failWith(new GateAutomationException('timeout'));
        $this->tick('2026-10-18 18:30:00');
        $this->assertNull(GateEvent::first()->applied_start_at);

        $this->fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $this->fake);
        $this->tick('2026-10-18 18:31:00');

        $this->assertSame([false], $this->fake->automationCalls);
    }

    public function test_evento_perdido_inteiro_nao_dispara_depois(): void
    {
        $this->event();

        $this->tick('2026-10-18 23:30:00');

        $this->assertSame([], $this->fake->automationCalls);
    }
}
