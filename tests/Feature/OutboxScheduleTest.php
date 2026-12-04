<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class OutboxScheduleTest extends TestCase
{
    public function test_send_logs_is_scheduled_daily_at_configured_time(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'portaria:send-logs'));

        $this->assertCount(1, $events, 'esperado um único agendamento de portaria:send-logs');
        $this->assertSame('10 22 * * *', $events->first()->expression);
    }
}
