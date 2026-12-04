<?php

namespace Tests\Unit;

use App\Outbox\Clients\FakeAccessLogClient;
use App\Outbox\DTO\AccessLogAck;
use RuntimeException;
use Tests\TestCase;

class FakeAccessLogClientTest extends TestCase
{
    public function test_records_batches_and_accepts_all_ids_by_default(): void
    {
        $fake = new FakeAccessLogClient;

        $ack = $fake->send([['id' => 1], ['id' => 2]]);

        $this->assertCount(1, $fake->sentBatches);
        $this->assertSame([['id' => 1], ['id' => 2]], $fake->sentBatches[0]);
        $this->assertSame([1, 2], $ack->accepted);
        $this->assertSame([], $ack->rejected);
    }

    public function test_ack_using_custom_resolver(): void
    {
        $fake = new FakeAccessLogClient;
        $fake->ackUsing(fn (array $logs) => new AccessLogAck(
            accepted: [],
            rejected: [['source_id' => $logs[0]['id'], 'reason' => 'poison']],
        ));

        $ack = $fake->send([['id' => 9]]);

        $this->assertSame([], $ack->accepted);
        $this->assertSame(9, $ack->rejected[0]['source_id']);
    }

    public function test_fail_with_throws(): void
    {
        $fake = new FakeAccessLogClient;
        $fake->failWith(new RuntimeException('boom'));

        $this->expectException(RuntimeException::class);
        $fake->send([['id' => 1]]);
    }
}
