<?php

namespace Tests\Unit;

use App\Catalog\Clients\HttpCatalogClient;
use Carbon\Carbon;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class HttpCatalogClientTest extends TestCase
{
    private function client(string $authHeaderValue = 'central', int $portariaId = 1): HttpCatalogClient
    {
        return new HttpCatalogClient(
            baseUrl: 'https://central.example.com',
            catalogPath: '/api/gate/catalog',
            authHeaderValue: $authHeaderValue,
            portariaId: $portariaId,
        );
    }

    private function catalogPayload(string $generatedAt = '2026-06-30T10:00:00.000000Z'): array
    {
        return [
            'generatedAt' => $generatedAt,
            'gates' => [['external_id' => 1, 'name' => 'Portaria Principal', 'description' => null, 'active' => true]],
            'groups' => [['external_id' => 3, 'name' => 'Funcionários', 'description' => null, 'active' => true]],
            'vehicles' => [['external_id' => 12, 'name' => 'Empilhadeira 03', 'license_plate' => 'EMP-0003', 'model' => 'Toyota']],
            'staff' => [],
            'groupGateLinks' => [['external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1]],
            'tagGroupLinks' => [['external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 12, 'group_external_id' => 3, 'tag_code' => 'ABCD1234', 'active' => true]],
            'schedules' => [['external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '18:00']],
        ];
    }

    public function test_maps_full_central_payload_into_catalog_snapshot(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response($this->catalogPayload()),
        ]);

        $snapshot = $this->client()->fetchCatalog(null);

        $this->assertSame(1, $snapshot->gates[0]['external_id']);
        $this->assertSame('Portaria Principal', $snapshot->gates[0]['name']);
        $this->assertSame(3, $snapshot->groups[0]['external_id']);
        $this->assertSame(12, $snapshot->vehicles[0]['external_id']);
        $this->assertSame('EMP-0003', $snapshot->vehicles[0]['license_plate']);
        $this->assertSame(7, $snapshot->groupGateLinks[0]['external_id']);
        $this->assertSame(1, $snapshot->groupGateLinks[0]['gate_external_id']);
        $this->assertSame(42, $snapshot->tagGroupLinks[0]['external_id']);
        $this->assertSame('ABCD1234', $snapshot->tagGroupLinks[0]['tag_code']);
        $this->assertTrue((bool) $snapshot->tagGroupLinks[0]['active']);
        $this->assertSame(15, $snapshot->schedules[0]['external_id']);
        $this->assertSame('monday', $snapshot->schedules[0]['weekday']);
        $this->assertSame('08:00', $snapshot->schedules[0]['start_time']);
        $this->assertTrue(Carbon::parse('2026-06-30T10:00:00Z')->equalTo($snapshot->generatedAt));
    }

    public function test_catalogo_sem_events_vira_lista_vazia(): void
    {
        Http::fake(['*/api/gate/catalog' => Http::response($this->catalogPayload())]);

        $snapshot = $this->client()->fetchCatalog(null);

        $this->assertSame([], $snapshot->events);
    }

    public function test_catalogo_com_events_repassa_a_lista(): void
    {
        Http::fake(['*/api/gate/catalog' => Http::response($this->catalogPayload() + [
            'events' => [['external_id' => 1, 'name' => 'X', 'date' => '2026-10-18', 'start_time' => '18:00', 'end_time' => '19:00', 'removed' => false]],
        ])]);

        $snapshot = $this->client()->fetchCatalog(null);

        $this->assertCount(1, $snapshot->events);
    }

    public function test_sends_x_since_header_when_since_is_provided(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response($this->catalogPayload()),
        ]);

        $since = Carbon::parse('2026-06-30T09:00:00Z');
        $this->client()->fetchCatalog($since);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/api/gate/catalog') &&
            $req->hasHeader('X-Since', $since->toISOString())
        );
    }

    public function test_omits_x_since_header_on_full_sync(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response($this->catalogPayload()),
        ]);

        $this->client()->fetchCatalog(null);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/api/gate/catalog') &&
            ! $req->hasHeader('X-Since')
        );
    }

    public function test_sends_authorization_header_with_configured_value(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response($this->catalogPayload()),
        ]);

        $this->client('outro-valor')->fetchCatalog(null);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/api/gate/catalog') &&
            $req->hasHeader('Authorization', 'outro-valor')
        );
    }

    public function test_sends_x_portaria_id_header_with_configured_value(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response($this->catalogPayload()),
        ]);

        $this->client(portariaId: 7)->fetchCatalog(null);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/api/gate/catalog') &&
            $req->hasHeader('X-Portaria-Id', '7')
        );
    }

    public function test_throws_when_generated_at_is_missing(): void
    {
        // 200 malformado: sem generatedAt. Não pode virar now() silenciosamente
        // (envenenaria synced_through e o since do próximo delta).
        $payload = $this->catalogPayload();
        unset($payload['generatedAt']);
        Http::fake(['*/api/gate/catalog' => Http::response($payload)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('generatedAt');
        $this->client()->fetchCatalog(null);
    }

    public function test_throws_when_generated_at_is_null(): void
    {
        // Pior caso: generatedAt presente porém null. Sem warning de chave ausente,
        // Carbon::parse(null) viraria now() silenciosamente e envenenaria o cursor.
        $payload = $this->catalogPayload();
        $payload['generatedAt'] = null;
        Http::fake(['*/api/gate/catalog' => Http::response($payload)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('generatedAt');
        $this->client()->fetchCatalog(null);
    }

    public function test_throws_when_a_collection_is_missing(): void
    {
        // 200 malformado: sem a coleção de gates. Deve falhar claro, não passar null adiante.
        $payload = $this->catalogPayload();
        unset($payload['gates']);
        Http::fake(['*/api/gate/catalog' => Http::response($payload)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gates');
        $this->client()->fetchCatalog(null);
    }

    public function test_throws_on_500_response(): void
    {
        Http::fake([
            '*/api/gate/catalog' => Http::response('Server Error', 500),
        ]);

        $this->expectException(RequestException::class);
        $this->client()->fetchCatalog(null);
    }
}
