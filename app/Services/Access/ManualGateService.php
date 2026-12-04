<?php

namespace App\Services\Access;

use App\Enums\AccessDecision;
use App\Enums\DenyReason;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateOpenException;
use App\Models\AccessRecord;
use Illuminate\Support\Facades\Log;

class ManualGateService
{
    public function __construct(private RaspberryGateClient $raspberry) {}

    public function open(string $operator, int $portariaId): bool
    {
        return $this->pulse($operator, $portariaId, 'Falha ao comandar abertura manual do portão');
    }

    /**
     * Ponto único de acionamento-com-registro: abre o portão e registra o acesso.
     * Em falha, loga o erro (com a mensagem do chamador) e registra o acesso negado.
     * Reusado pela abertura manual e pelas janelas agendadas.
     */
    public function pulse(string $operator, int $portariaId, string $failureMessage): bool
    {
        try {
            $this->raspberry->open($portariaId);
            AccessRecord::logManualOpen($operator, $portariaId, AccessDecision::Allowed);

            return true;
        } catch (GateOpenException $e) {
            Log::error($failureMessage, [
                'operator' => $operator,
                'portaria' => $portariaId,
                'erro' => $e->getMessage(),
            ]);
            AccessRecord::logManualOpen(
                $operator, $portariaId, AccessDecision::Denied, DenyReason::RaspberryFailure->value
            );

            return false;
        }
    }
}
