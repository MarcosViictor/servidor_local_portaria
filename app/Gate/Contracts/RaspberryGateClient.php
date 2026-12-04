<?php

namespace App\Gate\Contracts;

use App\Gate\GateStatus;

interface RaspberryGateClient
{
    /**
     * Comanda a abertura do portão no Raspberry.
     * Lança GateOpenException em falha, timeout ou resposta não-2xx.
     */
    public function open(int $portariaId): void;

    /**
     * Liga ou desliga a automação do relé no Pico (POST /api/automation). Desligada, o Pico
     * só pulsa pelo /open. Lança GateAutomationException em falha, timeout ou não-2xx.
     */
    public function setAutomation(bool $enabled): void;

    /**
     * Estado atual do portão (GET /api/status). Nunca lança: sem resposta = GateStatus::offline().
     */
    public function status(): GateStatus;
}
