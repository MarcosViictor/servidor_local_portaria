<?php

namespace App\Gate\Clients;

use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateAutomationException;
use App\Gate\Exceptions\GateOpenException;
use App\Gate\GateStatus;
use Illuminate\Support\Facades\Http;
use Throwable;

class HttpRaspberryGateClient implements RaspberryGateClient
{
    public function __construct(
        private string $host,
        private string $openPath,
        private ?string $secret,
        private int $timeoutSeconds,
    ) {}

    public function open(int $portariaId): void
    {
        $url = 'http://'.$this->host.$this->openPath;

        try {
            Http::withHeaders($this->authHeaders())
                ->timeout($this->timeoutSeconds)
                ->acceptJson()
                ->post($url, ['portaria' => $portariaId])
                ->throw();
        } catch (Throwable $e) {
            throw new GateOpenException(
                "Falha ao comandar abertura no Raspberry ({$url}): {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function setAutomation(bool $enabled): void
    {
        $url = 'http://'.$this->host.'/api/automation';

        try {
            Http::withHeaders($this->authHeaders())
                ->timeout($this->timeoutSeconds)
                ->acceptJson()
                ->post($url, ['enabled' => $enabled])
                ->throw();
        } catch (Throwable $e) {
            throw new GateAutomationException(
                "Falha ao mudar a automação do relé no Pico ({$url}): {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    /** @return array<string, string> o segredo do /open, que também protege /api/automation */
    private function authHeaders(): array
    {
        return $this->secret !== null && $this->secret !== '' ? ['Authorization' => $this->secret] : [];
    }

    /** Teto do GET de estado: a tela consulta a cada segundo e não pode empilhar requisições. */
    private const STATUS_TIMEOUT_SECONDS = 2;

    public function status(): GateStatus
    {
        try {
            $response = Http::connectTimeout(1)
                ->timeout(min($this->timeoutSeconds, self::STATUS_TIMEOUT_SECONDS))
                ->acceptJson()
                ->get('http://'.$this->host.'/api/status');

            return $response->successful() && is_array($response->json())
                ? GateStatus::fromPico($response->json())
                : GateStatus::offline();
        } catch (Throwable) {
            return GateStatus::offline();
        }
    }

    public function health(): bool
    {
        try {
            return Http::timeout($this->timeoutSeconds)
                ->acceptJson()
                ->get('http://'.$this->host.'/health')
                ->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
