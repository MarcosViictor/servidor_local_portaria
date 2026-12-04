<?php

namespace App\Console\Commands;

use App\Outbox\SendAccessLogsService;
use Illuminate\Console\Command;
use Throwable;

class SendAccessLogs extends Command
{
    protected $signature = 'portaria:send-logs';

    protected $description = 'Envia (outbox) os logs de acesso pendentes ao servidor central em lote.';

    public function handle(SendAccessLogsService $service): int
    {
        try {
            $s = $service->send();

            $this->info("Envio: {$s->accepted} aceitos, {$s->rejected} rejeitados em {$s->batches} lote(s).");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Falha no envio de logs: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
