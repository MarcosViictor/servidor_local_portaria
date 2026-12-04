<?php

namespace App\Gate\Clients;

use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\GateStatus;
use Throwable;

class FakeRaspberryGateClient implements RaspberryGateClient
{
    /** @var list<int> portariaId de cada chamada bem-sucedida a open() */
    public array $opened = [];

    /** @var list<bool> estado pedido em cada chamada bem-sucedida a setAutomation() */
    public array $automationCalls = [];

    private ?Throwable $failure = null;

    /** Sem Pico de verdade: "sem leitura" até um teste definir outro estado. */
    public GateStatus $status;

    public function __construct()
    {
        $this->status = GateStatus::unknown();
    }

    public function failWith(Throwable $failure): void
    {
        $this->failure = $failure;
    }

    public function open(int $portariaId): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $this->opened[] = $portariaId;
    }

    /** Como o Pico: guarda o pedido e passa a informá-lo no status(). */
    public function setAutomation(bool $enabled): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $this->automationCalls[] = $enabled;
        $this->status = new GateStatus(...[...get_object_vars($this->status), 'automationEnabled' => $enabled]);
    }

    public function status(): GateStatus
    {
        return $this->status;
    }
}
