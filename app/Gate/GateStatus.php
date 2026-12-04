<?php

namespace App\Gate;

/**
 * Estado do portão como a tela Portaria o desenha.
 *
 * Vem do GET /api/status do Pico (fromPico). Campo null = "sem leitura": o driver fake
 * não tem Pico, e firmware anterior às contagens (relay.cycle_stage etc.) não as envia.
 * offline() = o Pico não respondeu.
 *
 * Etapas do ciclo e tempos espelham o firmware (main.py, CYCLE_* e GateRelay).
 */
final class GateStatus
{
    public const GATE_CLOSED = 'fechado';

    public const GATE_OPEN = 'aberto';

    public const GATE_MOVING = 'movimento';

    public const GATE_FAULT = 'indisponivel';

    public const BARRIER_CLEAR = 'livre';

    public const BARRIER_BLOCKED = 'bloqueada';

    public const BARRIER_FAULT = 'indisponivel';

    /**
     * Quanto o portão de verdade leva de uma ponta à outra. O Pico não informa a posição no
     * meio do curso, então a tela anima o deslize nesse tempo (ver gate-panel @script).
     */
    public const TRAVEL_SECONDS = 12;

    /** Teto padrão do firmware (gate_max_open_seconds) quando o Pico não informa o dele. */
    public const MAX_OPEN_SECONDS = 180;

    /** Etapas visíveis do fechamento automático: [rótulo, limite em segundos]. */
    public const STEPS = [
        1 => ['Aguardando veículo', 60],
        2 => ['Veículo cruzando', 120],
        3 => ['Contagem para fechar', 10],
        4 => ['Fechando', 45],
    ];

    private const TONES = [
        'ok' => ['#dcfce7', '#15803d'],
        'bad' => ['#fee2e2', '#dc2626'],
        'warn' => ['#fef3c7', '#b45309'],
        'info' => ['#eff6ff', '#2563eb'],
        'off' => ['#f1f5f9', '#64748b'],
    ];

    /**
     * @param  array<string, int|float>  $readerStamps  última leitura de cada leitor ('entrada'/'saida'),
     *                                                  no relógio do Pico; só serve para comparar entre leituras
     */
    public function __construct(
        public readonly ?string $gate = null,
        public readonly ?string $barrier = null,
        public readonly ?bool $relayActive = null,
        public readonly ?int $cycleStage = null,
        public readonly ?int $cycleSeconds = null,
        public readonly ?int $openForSeconds = null,
        public readonly bool $online = true,
        public readonly array $readerStamps = [],
        public readonly ?int $maxOpenSeconds = null,
        // Automação do relé. null = firmware que ainda não informa.
        public readonly ?bool $automationEnabled = null,
    ) {}

    public static function unknown(): self
    {
        return new self;
    }

    public static function offline(): self
    {
        return new self(online: false);
    }

    /** Monta o estado a partir do corpo do GET /api/status do firmware. */
    public static function fromPico(array $body): self
    {
        $gate = match (data_get($body, 'sensors.hall.state')) {
            'Fechado' => self::GATE_CLOSED,
            'Aberto' => self::GATE_OPEN,
            'Em movimento' => self::GATE_MOVING,
            'Hall indisponivel' => self::GATE_FAULT,
            default => null,
        };

        $barrier = match (true) {
            data_get($body, 'sensors.barrier.label') === 'Barreira indisponivel' => self::BARRIER_FAULT,
            data_get($body, 'sensors.barrier.clear') === true => self::BARRIER_CLEAR,
            data_get($body, 'sensors.barrier.clear') === false => self::BARRIER_BLOCKED,
            default => null,
        };

        $busy = data_get($body, 'relay.is_busy');
        $int = fn (string $key): ?int => is_numeric($v = data_get($body, $key)) ? (int) $v : null;

        $stamps = [];
        foreach ((array) data_get($body, 'readers', []) as $reader) {
            if (isset($reader['direction'], $reader['timestamp'])) {
                $stamps[$reader['direction']] = $reader['timestamp'];
            }
        }

        return new self(
            gate: $gate,
            barrier: $barrier,
            relayActive: is_bool($busy) ? $busy : null,
            cycleStage: $int('relay.cycle_stage'),
            cycleSeconds: $int('relay.cycle_seconds'),
            openForSeconds: $int('relay.open_for_seconds'),
            readerStamps: $stamps,
            maxOpenSeconds: $int('relay.max_open_seconds'),
            automationEnabled: is_bool($auto = data_get($body, 'automation.enabled')) ? $auto : null,
        );
    }

    public function known(): bool
    {
        return $this->gate !== null;
    }

    public function gateLabel(): string
    {
        return match ($this->gate) {
            self::GATE_CLOSED => 'Fechado',
            self::GATE_OPEN => 'Aberto',
            self::GATE_MOVING => 'Em movimento',
            self::GATE_FAULT => 'Hall indisponível',
            default => $this->online ? 'Sem leitura' : 'Sem dados',
        };
    }

    public function lampColor(): string
    {
        return match ($this->gate) {
            self::GATE_CLOSED => '#dc2626',
            self::GATE_OPEN => '#16a34a',
            self::GATE_MOVING => '#f59e0b',
            default => '#94a3b8',
        };
    }

    /** Cor de cada ponto Hall (A, B): os ímãs vistos são 2 fechado, 1 aberto, 0 em movimento. */
    public function hallDots(): array
    {
        $magnets = match ($this->gate) {
            self::GATE_CLOSED => 2,
            self::GATE_OPEN => 1,
            default => 0,
        };

        if ($this->gate === self::GATE_FAULT) {
            return ['#dc2626', '#dc2626'];
        }

        return [
            $magnets >= 1 ? '#16a34a' : '#94a3b8',
            $magnets >= 2 ? '#16a34a' : '#94a3b8',
        ];
    }

    /** Posição do portão de 0 (fechado) a 1 (aberto). O Pico não informa o meio do curso. */
    public function gatePosition(): float
    {
        return match ($this->gate) {
            self::GATE_OPEN => 1.0,
            self::GATE_MOVING => 0.5,
            default => 0.0,
        };
    }

    public function beamColor(): string
    {
        return match ($this->barrier) {
            self::BARRIER_CLEAR => 'rgba(22,163,74,.6)',
            self::BARRIER_BLOCKED => '#dc2626',
            default => '#94a3b8',
        };
    }

    public function blocked(): bool
    {
        return $this->barrier === self::BARRIER_BLOCKED;
    }

    /** @return list<array{icon:string,name:string,value:string,bg:string,fg:string}> */
    public function sensors(): array
    {
        $gate = match ($this->gate) {
            self::GATE_CLOSED => 'info',
            self::GATE_OPEN => 'ok',
            self::GATE_MOVING => 'warn',
            self::GATE_FAULT => 'bad',
            default => 'off',
        };

        [$barrierValue, $barrierTone] = match ($this->barrier) {
            self::BARRIER_CLEAR => ['Acesso livre', 'ok'],
            self::BARRIER_BLOCKED => ['Veículo no caminho', 'bad'],
            self::BARRIER_FAULT => ['Barreira indisponível', 'off'],
            default => ['—', 'off'],
        };

        [$relayValue, $relayTone] = match ($this->relayActive) {
            true => ['Pulso ativo', 'warn'],
            false => ['Em repouso', 'off'],
            null => ['—', 'off'],
        };

        $row = fn (string $icon, string $name, string $value, string $tone) => [
            'icon' => $icon, 'name' => $name, 'value' => $value,
            'bg' => self::TONES[$tone][0], 'fg' => self::TONES[$tone][1],
        ];

        return [
            $row($this->gate === self::GATE_OPEN ? 'ph-lock-simple-open' : 'ph-lock-simple', 'Portão',
                $this->known() ? $this->gateLabel() : '—', $gate),
            $row('ph-broadcast', 'Sensor de barreira', $barrierValue, $barrierTone),
            $row('ph-lightning', 'Relé do portão', $relayValue, $relayTone),
        ];
    }

    public function obstacle(): bool
    {
        return $this->cycleStage >= 5;
    }

    /** Etapa visível (1–4) correspondente ao estágio do firmware; 0 = sem ciclo ou sem leitura. */
    private function activeStep(): int
    {
        return $this->cycleStage ? min($this->cycleStage, 4) : 0;
    }

    public function cycleLabel(): string
    {
        if (! $this->online) {
            return 'Sem dados';
        }

        if ($this->cycleStage === null) {
            return 'Sem leitura';
        }

        return match (true) {
            $this->cycleStage === 0 => 'Sem ciclo',
            $this->obstacle() => 'Obstáculo no fechamento',
            default => self::STEPS[$this->cycleStage][0],
        };
    }

    public function cycleColor(): string
    {
        return match (true) {
            ! $this->online || $this->cycleStage === null => '#64748b',
            $this->obstacle() => '#dc2626',
            $this->cycleStage > 0 => '#2563eb',
            default => '#1f2937',
        };
    }

    /** Tempo restante grande do cabeçalho; "—" sem ciclo ou com o portão parado no obstáculo. */
    public function cycleRemaining(): string
    {
        if (! $this->online || ! $this->cycleStage || in_array($this->cycleStage, [5, 7], true)
            || $this->cycleSeconds === null) {
            return '—';
        }

        return self::duration($this->cycleSeconds);
    }

    /** @return list<array{label:string,limit:string,state:string,pct:float,note:string}> */
    public function steps(): array
    {
        $active = $this->activeStep();
        $steps = [];

        foreach (self::STEPS as $i => [$label, $limit]) {
            $state = match (true) {
                $i === $active && $this->obstacle() => 'obstacle',
                $i === $active => 'active',
                $i < $active => 'done',
                default => 'pending',
            };

            $steps[] = [
                'label' => $state === 'obstacle' ? 'Obstáculo' : $label,
                'limit' => self::duration($limit),
                'state' => $state,
                'pct' => match ($state) {
                    'active' => max(0, min(100, ($this->cycleSeconds ?? 0) / $limit * 100)),
                    'done', 'obstacle' => 100,
                    default => 0,
                },
                'note' => match ($state) {
                    'active' => self::duration($this->cycleSeconds ?? 0),
                    'done' => 'Concluído',
                    'obstacle' => 'Parado',
                    default => '',
                },
            ];
        }

        return $steps;
    }

    public function maxOpenCounting(): bool
    {
        return ($this->openForSeconds ?? 0) > 0;
    }

    private function maxOpen(): int
    {
        return $this->maxOpenSeconds ?: self::MAX_OPEN_SECONDS;
    }

    public function maxOpenLabel(): string
    {
        return self::duration($this->maxOpen() - ($this->maxOpenCounting() ? $this->openForSeconds : 0));
    }

    public function maxOpenColor(): string
    {
        if (! $this->maxOpenCounting()) {
            return '#94a3b8';
        }

        return $this->maxOpen() - $this->openForSeconds <= 30 ? '#dc2626' : '#b45309';
    }

    public function maxOpenPct(): float
    {
        return min(100, ($this->openForSeconds ?? 0) / $this->maxOpen() * 100);
    }

    /** 3:00 a partir de um minuto, 45s abaixo disso. */
    public static function duration(int $seconds): string
    {
        $seconds = max(0, $seconds);

        return $seconds >= 60
            ? intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT)
            : $seconds.'s';
    }
}
