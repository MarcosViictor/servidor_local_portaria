<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScheduleMutexExpirationTest extends TestCase
{
    /**
     * O mutex do withoutOverlapping() é gravado no cache em arquivo, dentro do bind mount, e
     * sobrevive a uma queda de energia. Com o default de 1440 minutos o agendamento ficaria
     * travado por até 24h depois de a portaria religar.
     */
    #[DataProvider('comandosAgendados')]
    public function test_agendamento_expira_o_mutex_em_prazo_curto(string $command, int $expiresAt): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', $command));

        $this->assertCount(1, $events, "esperado um único agendamento de {$command}");

        $event = $events->first();

        $this->assertTrue($event->withoutOverlapping, "{$command} deveria usar withoutOverlapping()");
        $this->assertSame($expiresAt, $event->expiresAt);
        $this->assertLessThan(
            1440,
            $event->expiresAt,
            "{$command} está com o default de 24h: um desligamento abrupto travaria o agendamento até o dia seguinte"
        );
    }

    public static function comandosAgendados(): array
    {
        return [
            'sync do catálogo' => ['portaria:sync', 10],
            'janelas de portão' => ['portaria:run-gate-schedules', 5],
            'envio de logs' => ['portaria:send-logs', 60],
        ];
    }
}
