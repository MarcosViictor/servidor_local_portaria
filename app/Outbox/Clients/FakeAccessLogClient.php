<?php

namespace App\Outbox\Clients;

use App\Outbox\Contracts\AccessLogClient;
use App\Outbox\DTO\AccessLogAck;
use Throwable;

class FakeAccessLogClient implements AccessLogClient
{
    /** @var array<int, array<int, array<string, mixed>>> */
    public array $sentBatches = [];

    private ?Throwable $failure = null;

    /** @var null|callable(array<int, array<string, mixed>>): AccessLogAck */
    private $ackResolver = null;

    public function failWith(Throwable $failure): void
    {
        $this->failure = $failure;
    }

    /** @param  callable(array<int, array<string, mixed>>): AccessLogAck  $resolver */
    public function ackUsing(callable $resolver): void
    {
        $this->ackResolver = $resolver;
    }

    public function send(array $logs): AccessLogAck
    {
        $this->sentBatches[] = $logs;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        if ($this->ackResolver !== null) {
            return ($this->ackResolver)($logs);
        }

        return new AccessLogAck(
            accepted: array_values(array_map(fn (array $row) => $row['id'], $logs)),
            rejected: [],
        );
    }
}
