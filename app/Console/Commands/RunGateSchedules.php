<?php

namespace App\Console\Commands;

use App\Services\Access\EventAutomationService;
use App\Services\Access\GateScheduleService;
use Illuminate\Console\Command;
use Throwable;

class RunGateSchedules extends Command
{
    protected $signature = 'portaria:run-gate-schedules';

    protected $description = 'Desativa/reativa o relé conforme os eventos e abre/fecha o portão conforme as janelas agendadas (1 pulso no início, 1 no fim).';

    public function handle(EventAutomationService $events, GateScheduleService $service): int
    {
        $portariaId = (int) config('central.portaria_id');
        // Antes das janelas: o relé desativado por evento já suspende as janelas no mesmo minuto.
        // Falha nos eventos não pula as janelas (um evento não confirmado as suspende sozinho).
        try {
            $events->run($portariaId, now());
        } catch (Throwable $e) {
            report($e);
        }
        $service->run($portariaId, now());

        return self::SUCCESS;
    }
}
