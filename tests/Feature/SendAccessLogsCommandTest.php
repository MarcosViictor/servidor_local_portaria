<?php

namespace Tests\Feature;

use App\Models\AccessRecord;
use App\Outbox\Clients\FakeAccessLogClient;
use App\Outbox\Contracts\AccessLogClient;
use App\Outbox\SendAccessLogsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SendAccessLogsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_succeeds(): void
    {
        AccessRecord::create([
            'tag_code' => 'TAG', 'portaria_external_id' => 7, 'decision' => 'allowed',
            'type' => 'tag', 'decided_at' => now(),
        ]);
        $this->app->instance(AccessLogClient::class, new FakeAccessLogClient);

        $this->artisan('portaria:send-logs')->assertExitCode(0);
    }

    public function test_command_fails_when_service_throws(): void
    {
        $this->mock(SendAccessLogsService::class, function ($mock) {
            $mock->shouldReceive('send')->once()->andThrow(new RuntimeException('banco caiu'));
        });

        $this->artisan('portaria:send-logs')->assertExitCode(1);
    }
}
