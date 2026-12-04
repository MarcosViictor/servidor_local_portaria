<?php

namespace Tests\Unit;

use App\Gate\GateStatus;
use PHPUnit\Framework\TestCase;

class GateStatusTest extends TestCase
{
    public function test_unknown_state_renders_neutral(): void
    {
        $s = GateStatus::unknown();

        $this->assertSame('Sem leitura', $s->gateLabel());
        $this->assertSame('Sem leitura', $s->cycleLabel());
        $this->assertSame('—', $s->cycleRemaining());
        $this->assertSame(['—', '—', '—'], array_column($s->sensors(), 'value'));
        $this->assertSame(['pending', 'pending', 'pending', 'pending'], array_column($s->steps(), 'state'));
        $this->assertSame('3:00', $s->maxOpenLabel());
    }

    public function test_crossing_stage_marks_previous_done_and_counts_down(): void
    {
        $s = new GateStatus(gate: GateStatus::GATE_OPEN, barrier: GateStatus::BARRIER_BLOCKED,
            relayActive: false, cycleStage: 2, cycleSeconds: 90);

        $this->assertSame('Veículo cruzando', $s->cycleLabel());
        $this->assertSame('1:30', $s->cycleRemaining());
        $this->assertSame(['done', 'active', 'pending', 'pending'], array_column($s->steps(), 'state'));
        $this->assertSame(75.0, $s->steps()[1]['pct']);
        $this->assertSame(['Aberto', 'Veículo no caminho', 'Em repouso'], array_column($s->sensors(), 'value'));
        $this->assertTrue($s->blocked());
    }

    public function test_obstacle_stages_collapse_on_closing_step(): void
    {
        foreach ([5, 6, 7] as $stage) {
            $s = new GateStatus(gate: GateStatus::GATE_MOVING, cycleStage: $stage, cycleSeconds: 3);

            $this->assertSame('Obstáculo no fechamento', $s->cycleLabel());
            $this->assertSame(['done', 'done', 'done', 'obstacle'], array_column($s->steps(), 'state'));
        }

        // Só a pausa antes de reabrir (6) tem contagem; parado (5) e soltando o relé (7) mostram "—".
        $this->assertSame('—', (new GateStatus(gate: GateStatus::GATE_MOVING, cycleStage: 5, cycleSeconds: 1))->cycleRemaining());
        $this->assertSame('3s', (new GateStatus(gate: GateStatus::GATE_MOVING, cycleStage: 6, cycleSeconds: 3))->cycleRemaining());
    }

    public function test_max_open_turns_red_in_last_30_seconds(): void
    {
        $this->assertSame('#b45309', (new GateStatus(gate: GateStatus::GATE_OPEN, openForSeconds: 100))->maxOpenColor());
        $this->assertSame('#dc2626', (new GateStatus(gate: GateStatus::GATE_OPEN, openForSeconds: 155))->maxOpenColor());
        $this->assertSame('25s', (new GateStatus(gate: GateStatus::GATE_OPEN, openForSeconds: 155))->maxOpenLabel());
    }

    /** Corpo do GET /api/status como o firmware monta (main.py). */
    private function picoBody(string $hall = 'Aberto', bool $clear = true, string $barrierLabel = 'Acesso livre', bool $busy = false, array $counts = []): array
    {
        return [
            'sensors' => [
                'barrier' => ['clear' => $clear, 'label' => $barrierLabel],
                'hall' => ['label' => $hall, 'state' => $hall, 'is_closed' => $hall === 'Fechado'],
                'pins' => [],
            ],
            'readers' => [
                ['direction' => 'entrada', 'uart' => 1, 'rx_pin' => 5, 'ready' => true, 'last_tag' => 'E2801170AB', 'timestamp' => 1234],
                ['direction' => 'saida', 'uart' => 0, 'rx_pin' => 1, 'ready' => true, 'last_tag' => 'Nenhuma', 'timestamp' => 0],
            ],
            'wifi' => [],
            'relay' => ['is_busy' => $busy, 'relay_pin' => 16, 'gate_open_duration' => 5, 'last_status' => 'Pronto'] + $counts,
            'relogio' => ['sincronizado' => false, 'agora_unix' => null],
        ];
    }

    public function test_from_pico_traduz_halls_barreira_rele_e_leitores(): void
    {
        $s = GateStatus::fromPico($this->picoBody(hall: 'Fechado', clear: false, barrierLabel: 'Veículo no caminho'));

        $this->assertSame(GateStatus::GATE_CLOSED, $s->gate);
        $this->assertSame(GateStatus::BARRIER_BLOCKED, $s->barrier);
        $this->assertFalse($s->relayActive);
        $this->assertSame(['entrada' => 1234, 'saida' => 0], $s->readerStamps);
        // O firmware ainda não manda a etapa do ciclo: continua "sem leitura", não "sem ciclo".
        $this->assertNull($s->cycleStage);
        $this->assertSame('Sem leitura', $s->cycleLabel());
    }

    public function test_from_pico_barreira_e_hall_indisponiveis(): void
    {
        // Sem o pino da barreira o firmware manda clear=true com o rótulo de indisponível.
        $s = GateStatus::fromPico($this->picoBody(hall: 'Hall indisponivel', clear: true, barrierLabel: 'Barreira indisponivel'));

        $this->assertSame(GateStatus::GATE_FAULT, $s->gate);
        $this->assertSame(GateStatus::BARRIER_FAULT, $s->barrier);
        $this->assertSame(['#dc2626', '#dc2626'], $s->hallDots());
    }

    public function test_offline_mostra_sem_dados(): void
    {
        $s = GateStatus::offline();

        $this->assertFalse($s->online);
        $this->assertSame('Sem dados', $s->gateLabel());
        $this->assertSame('Sem dados', $s->cycleLabel());
        $this->assertSame(['—', '—', '—'], array_column($s->sensors(), 'value'));
    }

    public function test_from_pico_le_as_contagens_do_ciclo_e_do_tempo_aberto(): void
    {
        $s = GateStatus::fromPico($this->picoBody(counts: [
            'cycle_stage' => 3, 'cycle_seconds' => 7, 'open_for_seconds' => null, 'max_open_seconds' => 120,
        ]));

        $this->assertSame('Contagem para fechar', $s->cycleLabel());
        $this->assertSame('7s', $s->cycleRemaining());
        $this->assertSame(['done', 'done', 'active', 'pending'], array_column($s->steps(), 'state'));
        $this->assertSame('2:00', $s->maxOpenLabel()); // limite configurado no Pico, não o padrão 3:00
    }

    public function test_tempo_maximo_aberto_usa_o_limite_do_pico(): void
    {
        $s = GateStatus::fromPico($this->picoBody(counts: [
            'cycle_stage' => 0, 'cycle_seconds' => null, 'open_for_seconds' => 100, 'max_open_seconds' => 120,
        ]));

        $this->assertSame('Sem ciclo', $s->cycleLabel());
        $this->assertSame('20s', $s->maxOpenLabel());
        $this->assertSame('#dc2626', $s->maxOpenColor()); // últimos 30s do limite de 2:00
        $this->assertTrue($s->maxOpenCounting());
    }

    public function test_from_pico_le_a_automacao_e_ausencia_e_null(): void
    {
        $this->assertTrue(GateStatus::fromPico($this->picoBody() + ['automation' => ['enabled' => true]])->automationEnabled);
        $this->assertFalse(GateStatus::fromPico($this->picoBody() + ['automation' => ['enabled' => false]])->automationEnabled);
        // Firmware sem a chave ou valor torto: sem leitura.
        $this->assertNull(GateStatus::fromPico($this->picoBody())->automationEnabled);
        $this->assertNull(GateStatus::fromPico($this->picoBody() + ['automation' => ['enabled' => 'no']])->automationEnabled);
    }
}
