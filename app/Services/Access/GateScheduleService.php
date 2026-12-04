<?php

namespace App\Services\Access;

use App\Models\GateEvent;
use App\Models\GateSchedule;
use Carbon\CarbonInterface;

class GateScheduleService
{
    private const FAIL_MESSAGE = 'Falha ao disparar janela agendada do portão';

    public function __construct(
        private ManualGateService $manual,
        private GateAutomationService $automation,
    ) {}

    /** Resposta do Pico desta rodada: só consulta se alguma janela tiver o que disparar. */
    private ?bool $paused = null;

    /** Roda a cada minuto: abre/fecha as janelas devidas da portaria. */
    public function run(int $portariaId, CarbonInterface $now): void
    {
        $this->paused = null;
        $today = $now->toDateString();
        $iso = $now->isoWeekday(); // 1..7

        $schedules = GateSchedule::active()
            ->where('portaria_external_id', $portariaId)
            ->get();

        // ABRE: só nos dias que batem e dentro da janela [início, fim), 1x por dia.
        foreach ($schedules->filter(fn (GateSchedule $s) => in_array($iso, $s->weekdays, true)) as $s) {
            $start = $now->copy()->setTimeFromTimeString($s->start_time->format('H:i'));
            $end = $now->copy()->setTimeFromTimeString($s->end_time->format('H:i'));

            if ($now->greaterThanOrEqualTo($start) && $now->lessThan($end)
                && optional($s->last_opened_on)->toDateString() !== $today) {
                if ($this->automationPaused($portariaId, $now)) {
                    // Descarta a janela inteira: abrir/fechar atrasado ao religar pegaria gente no portão.
                    $s->update(['last_opened_on' => $today, 'last_closed_on' => $today]);
                } elseif ($this->manual->pulse("Agendamento: {$s->name} (abriu)", $portariaId, self::FAIL_MESSAGE)) {
                    $s->update(['last_opened_on' => $today]);
                }
            }
        }

        // FECHA (recuperável): qualquer janela com abertura pendente cujo fim já passou,
        // mesmo em dias seguintes — não depende do weekday bater hoje.
        foreach ($schedules as $s) {
            if ($s->last_opened_on === null) {
                continue; // nunca abriu → nada a fechar
            }
            if ($s->last_closed_on !== null && $s->last_closed_on->greaterThanOrEqualTo($s->last_opened_on)) {
                continue; // já fechou esta abertura
            }

            $end = $s->last_opened_on->copy()->setTimeFromTimeString($s->end_time->format('H:i'));
            if ($now->lessThan($end)) {
                continue;
            }
            if ($this->automationPaused($portariaId, $now)
                || $this->manual->pulse("Agendamento: {$s->name} (fechou)", $portariaId, self::FAIL_MESSAGE)) {
                $s->update(['last_closed_on' => $today]);
            }
        }
    }

    /**
     * Automação do relé desligada: as janelas usam o mesmo /open do botão manual,
     * então o Pico não as distingue — quem as suspende é o servidor. Firmware que ainda não
     * informa o estado → vale o último comando registrado (ver GateAutomationService::enabled).
     * Evento em curso que o Pico não confirmou também suspende: um pulso fecharia o portão no evento.
     */
    private function automationPaused(int $portariaId, CarbonInterface $now): bool
    {
        return $this->paused ??= GateEvent::unconfirmedActive($now) !== null
            || ! $this->automation->enabled($this->automation->status(), $portariaId);
    }
}
