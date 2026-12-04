<?php

namespace Tests\Unit;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FakeCatalogClientTest extends TestCase
{
    public function test_returns_configured_snapshot_and_records_since(): void
    {
        $snapshot = new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T12:00:00Z'),
            gates: [['external_id' => 1, 'name' => 'Principal', 'description' => null, 'active' => true]],
            groups: [],
            vehicles: [],
            staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [],
        );
        $client = new FakeCatalogClient($snapshot);

        $since = Carbon::parse('2026-06-29T00:00:00Z');
        $result = $client->fetchCatalog($since);

        $this->assertSame($snapshot, $result);
        $this->assertTrue($since->equalTo($client->lastSince));
    }

    public function test_can_be_set_to_fail(): void
    {
        $client = new FakeCatalogClient(CatalogSnapshot::empty());
        $client->failWith(new RuntimeException('boom'));

        $this->expectException(RuntimeException::class);
        $client->fetchCatalog(null);
    }
}
