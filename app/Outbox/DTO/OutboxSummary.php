<?php

namespace App\Outbox\DTO;

class OutboxSummary
{
    public function __construct(
        public readonly int $batches,
        public readonly int $sent,
        public readonly int $accepted,
        public readonly int $rejected,
    ) {}
}
