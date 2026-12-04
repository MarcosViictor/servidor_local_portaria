<?php

namespace App\Outbox\Clients;

use App\Outbox\Contracts\AccessLogClient;
use App\Outbox\DTO\AccessLogAck;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpAccessLogClient implements AccessLogClient
{
    public function __construct(
        private string $baseUrl,
        private string $accessLogPath,
        private string $authHeaderValue,
        private int $portariaId,
    ) {}

    public function send(array $logs): AccessLogAck
    {
        $response = Http::withHeaders([
            'Authorization' => $this->authHeaderValue,   // segredo literal, não Bearer
            'X-Portaria-Id' => (string) $this->portariaId,
        ])
            ->acceptJson()
            ->post(rtrim($this->baseUrl, '/').$this->accessLogPath, ['logs' => $logs])
            ->throw()          // 401/422/rede → RequestException (o serviço trata)
            ->json();

        return $this->toAck($response);
    }

    /**
     * Valida o envelope defensivamente: um 200 malformado não pode marcar
     * registros errados como enviados.
     */
    private function toAck(mixed $payload): AccessLogAck
    {
        if (! is_array($payload) || ($payload['success'] ?? null) !== true) {
            throw new RuntimeException('Resposta do endpoint de logs do servidor central sem "success": true.');
        }

        $accepted = $payload['accepted'] ?? null;
        if (! is_array($accepted) || array_filter($accepted, fn ($v) => ! is_int($v)) !== []) {
            throw new RuntimeException('Resposta do servidor central com "accepted" inválido (esperado array de inteiros).');
        }

        $rejected = $payload['rejected'] ?? [];
        if (! is_array($rejected)) {
            throw new RuntimeException('Resposta do servidor central com "rejected" inválido (esperado array).');
        }

        $rejected = array_map(fn ($item) => [
            'source_id' => is_array($item) && isset($item['source_id']) ? (int) $item['source_id'] : null,
            'reason' => is_array($item) ? (string) ($item['reason'] ?? '') : '',
        ], array_values($rejected));

        return new AccessLogAck(accepted: array_values($accepted), rejected: $rejected);
    }
}
