<?php

namespace App\Catalog\Clients;

use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpCatalogClient implements CatalogClient
{
    public function __construct(
        private string $baseUrl,
        private string $catalogPath,
        private string $authHeaderValue,
        private int $portariaId,
    ) {}

    public function fetchCatalog(?CarbonInterface $since): CatalogSnapshot
    {
        $headers = [
            'Authorization' => $this->authHeaderValue,
            'X-Portaria-Id' => (string) $this->portariaId,
        ];
        if ($since !== null) {
            $headers['X-Since'] = $since->toISOString();
        }

        $payload = Http::withHeaders($headers)
            ->acceptJson()
            ->get(rtrim($this->baseUrl, '/').$this->catalogPath)
            ->throw()
            ->json();

        return $this->toSnapshot($payload);
    }

    /**
     * Valida o envelope antes de usá-lo. Um 200 malformado não pode passar
     * silenciosamente: generatedAt ausente/nulo viraria now() (Carbon::parse(null))
     * e envenenaria synced_through e o since do próximo delta, pulando registros.
     */
    private function toSnapshot(mixed $payload): CatalogSnapshot
    {
        if (! is_array($payload)) {
            throw new RuntimeException('Resposta do catálogo do servidor central não é um objeto JSON válido.');
        }

        $generatedAt = $payload['generatedAt'] ?? null;
        if (! is_string($generatedAt) || trim($generatedAt) === '') {
            throw new RuntimeException("Resposta do catálogo do servidor central sem 'generatedAt' válido.");
        }

        foreach (['gates', 'groups', 'vehicles', 'staff', 'groupGateLinks', 'tagGroupLinks', 'schedules'] as $key) {
            if (! isset($payload[$key]) || ! is_array($payload[$key])) {
                throw new RuntimeException("Resposta do catálogo do servidor central sem a coleção '{$key}'.");
            }
        }

        // Opcional: a coleção events pode vir ausente em versões anteriores do servidor central.
        $events = $payload['events'] ?? [];
        if (! is_array($events)) {
            throw new RuntimeException("Resposta do catálogo do servidor central com 'events' inválido.");
        }

        return new CatalogSnapshot(
            generatedAt: Carbon::parse($generatedAt),
            gates: $payload['gates'],
            groups: $payload['groups'],
            vehicles: $payload['vehicles'],
            staff: $payload['staff'],
            groupGateLinks: $payload['groupGateLinks'],
            tagGroupLinks: $payload['tagGroupLinks'],
            schedules: $payload['schedules'],
            events: $events,
        );
    }
}
