<?php

namespace App\Outbox\Contracts;

use App\Outbox\DTO\AccessLogAck;

interface AccessLogClient
{
    /**
     * @param  array<int, array<string, mixed>>  $logs  Registros já mapeados (≤ 500).
     */
    public function send(array $logs): AccessLogAck;
}
