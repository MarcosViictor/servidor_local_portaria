<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Os prazos do withoutOverlapping() são explícitos de propósito. O mutex vive no cache
        // (CACHE_DRIVER=file, em storage/framework/cache, dentro do bind mount), logo persiste em
        // disco no host: se a energia cair no meio de uma execução — a portaria não tem nobreak —
        // o processo morre sem liberar a trava. Com o default de 1440 minutos o agendamento ficaria
        // parado por até 24h depois de religar, sem nada nos logs além do skip silencioso. Cada
        // valor abaixo é maior que a duração máxima plausível do comando e curto o bastante para a
        // portaria voltar a operar sozinha.

        // 1 requisição HTTP ao catálogo (timeout padrão de 30s do client) + upserts do delta.
        $schedule->command('portaria:sync')
            ->cron('*/'.config('central.sync_interval_minutes', 5).' * * * *')
            ->withoutOverlapping(10)
            ->runInBackground();

        // Banco local + chamadas ao Pico (estado, /api/automation por evento a aplicar e o pulso
        // das janelas), cada uma limitada a RASPBERRY_TIMEOUT_SECONDS: segundos, mesmo com o Pico fora.
        $schedule->command('portaria:run-gate-schedules')
            ->everyMinute()
            ->withoutOverlapping(5);

        // Fecho do dia: envia todos os pendentes no horário configurado (default 22:10).
        // Itera em lotes de até 500 até esvaziar o outbox, então um acúmulo de dias leva minutos.
        $schedule->command('portaria:send-logs')
            ->dailyAt(config('central.outbox_daily_time', '22:10'))
            ->withoutOverlapping(60)
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
