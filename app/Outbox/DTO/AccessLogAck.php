<?php

namespace App\Outbox\DTO;

class AccessLogAck
{
    /**
     * @param  array<int, int>  $accepted  source_ids persistidos (inclui duplicados idempotentes)
     * @param  array<int, array{source_id: ?int, reason: string}>  $rejected
     */
    public function __construct(
        public readonly array $accepted,
        public readonly array $rejected,
    ) {}
}
