<?php

namespace Tests\Feature;

use App\Models\AccessRecord;
use App\Outbox\Clients\FakeAccessLogClient;
use App\Outbox\Contracts\AccessLogClient;
use App\Outbox\DTO\AccessLogAck;
use App\Outbox\SendAccessLogsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SendAccessLogsTest extends TestCase
{
    use RefreshDatabase;

    private function record(array $overrides = []): AccessRecord
    {
        return AccessRecord::create(array_merge([
            'tag_code' => 'TAG', 'portaria_external_id' => 7, 'decision' => 'allowed',
            'type' => 'tag', 'decided_at' => now(),
        ], $overrides));
    }

    private function useFake(FakeAccessLogClient $fake): void
    {
        $this->app->instance(AccessLogClient::class, $fake);
    }

    public function test_pending_records_are_sent_and_accepted_are_marked(): void
    {
        $r1 = $this->record();
        $r2 = $this->record();
        $fake = new FakeAccessLogClient;
        $this->useFake($fake);

        $summary = $this->app->make(SendAccessLogsService::class)->send();

        $this->assertNotNull($r1->fresh()->sent_to_central_at);
        $this->assertNotNull($r2->fresh()->sent_to_central_at);
        $this->assertSame(2, $summary->accepted);
        $this->assertSame(1, $summary->batches);
        $this->assertCount(1, $fake->sentBatches);
    }

    public function test_rejected_records_stay_pending(): void
    {
        $r = $this->record();
        $fake = new FakeAccessLogClient;
        $fake->ackUsing(fn (array $logs) => new AccessLogAck(
            accepted: [],
            rejected: [['source_id' => $logs[0]['id'], 'reason' => 'poison']],
        ));
        $this->useFake($fake);

        $summary = $this->app->make(SendAccessLogsService::class)->send();

        $this->assertNull($r->fresh()->sent_to_central_at);
        $this->assertSame(1, $summary->rejected);
        $this->assertSame(0, $summary->accepted);
    }

    public function test_ignores_accepted_ids_outside_the_sent_batch(): void
    {
        $r = $this->record();
        $fake = new FakeAccessLogClient;
        $fake->ackUsing(fn (array $logs) => new AccessLogAck(
            accepted: [$logs[0]['id'], 999999],
            rejected: [],
        ));
        $this->useFake($fake);

        $summary = $this->app->make(SendAccessLogsService::class)->send();

        $this->assertNotNull($r->fresh()->sent_to_central_at);
        $this->assertSame(0, AccessRecord::where('id', 999999)->count());
        $this->assertSame(1, $summary->accepted);
    }

    public function test_already_sent_records_are_not_resent(): void
    {
        $old = $this->record();
        AccessRecord::where('id', $old->id)->update(['sent_to_central_at' => now()->subDay()]);
        $new = $this->record();
        $fake = new FakeAccessLogClient;
        $this->useFake($fake);

        $this->app->make(SendAccessLogsService::class)->send();

        $this->assertSame([$new->id], array_column($fake->sentBatches[0], 'id'));
        $this->assertNotNull($old->fresh()->sent_to_central_at);
        $this->assertNotNull($new->fresh()->sent_to_central_at);
    }

    public function test_whole_request_failure_marks_nothing(): void
    {
        $r1 = $this->record();
        $r2 = $this->record();
        $fake = new FakeAccessLogClient;
        $fake->failWith(new RuntimeException('rede caiu'));
        $this->useFake($fake);

        $summary = $this->app->make(SendAccessLogsService::class)->send();

        $this->assertNull($r1->fresh()->sent_to_central_at);
        $this->assertNull($r2->fresh()->sent_to_central_at);
        $this->assertSame(0, $summary->batches);
    }

    public function test_more_than_batch_size_is_sliced_into_batches(): void
    {
        config(['central.outbox_batch_size' => 2]);
        $this->record();
        $this->record();
        $this->record();
        $fake = new FakeAccessLogClient;
        $this->useFake($fake);

        $summary = $this->app->make(SendAccessLogsService::class)->send();

        $this->assertCount(2, $fake->sentBatches);   // 2 + 1
        $this->assertSame(3, $summary->sent);
        $this->assertSame(3, AccessRecord::whereNotNull('sent_to_central_at')->count());
    }

    public function test_self_heals_pending_from_previous_days(): void
    {
        $yesterday = $this->record(['decided_at' => now()->subDay()]);
        $today = $this->record();
        $fake = new FakeAccessLogClient;
        $this->useFake($fake);

        $this->app->make(SendAccessLogsService::class)->send();

        $this->assertNotNull($yesterday->fresh()->sent_to_central_at);
        $this->assertNotNull($today->fresh()->sent_to_central_at);
    }

    public function test_sends_denied_and_manual_records_with_conditional_fields(): void
    {
        $denied = $this->record([
            'decision' => 'denied', 'deny_reason' => 'tag fora do horário',
        ]);
        $manual = $this->record([
            'type' => 'manual', 'operator' => 'Fulano', 'tag_code' => null,
        ]);
        $fake = new FakeAccessLogClient;
        $this->useFake($fake);

        $this->app->make(SendAccessLogsService::class)->send();

        $payloads = collect($fake->sentBatches[0])->keyBy('id');

        $this->assertSame('denied', $payloads[$denied->id]['decision']);
        $this->assertSame('tag fora do horário', $payloads[$denied->id]['deny_reason']);
        $this->assertSame('manual', $payloads[$manual->id]['type']);
        $this->assertSame('Fulano', $payloads[$manual->id]['operator']);

        $this->assertNotNull($denied->fresh()->sent_to_central_at);
        $this->assertNotNull($manual->fresh()->sent_to_central_at);
    }
}
