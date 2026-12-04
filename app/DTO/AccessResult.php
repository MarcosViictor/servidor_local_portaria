<?php

namespace App\DTO;

use App\Enums\AccessDecision;

class AccessResult
{
    public function __construct(
        public readonly AccessDecision $decision,
        public readonly ?string $denyReason,
        public readonly ?int $tagGroupLinkExternalId,
    ) {}
}
