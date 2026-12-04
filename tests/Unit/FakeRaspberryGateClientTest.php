<?php

namespace Tests\Unit;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Exceptions\GateOpenException;
use PHPUnit\Framework\TestCase;

class FakeRaspberryGateClientTest extends TestCase
{
    public function test_records_opened_portaria_ids(): void
    {
        $client = new FakeRaspberryGateClient;

        $client->open(1);
        $client->open(7);

        $this->assertSame([1, 7], $client->opened);
    }

    public function test_can_be_set_to_fail(): void
    {
        $client = new FakeRaspberryGateClient;
        $client->failWith(new GateOpenException('boom'));

        $this->expectException(GateOpenException::class);
        $client->open(1);
    }
}
