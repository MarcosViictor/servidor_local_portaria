<?php

namespace App\Services\Access;

use App\DTO\AccessResult;
use App\Models\AccessRecord;

class AccessGatewayService
{
    public function __construct(private AccessValidatorService $validator) {}

    public function handle(string $tagCode, int $portariaExternalId): AccessResult
    {
        $result = $this->validator->validate($tagCode, $portariaExternalId);
        AccessRecord::logDecision($tagCode, $portariaExternalId, $result);

        return $result;
    }
}
