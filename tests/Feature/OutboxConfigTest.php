<?php

namespace Tests\Feature;

use Tests\TestCase;

class OutboxConfigTest extends TestCase
{
    public function test_outbox_config_defaults(): void
    {
        $this->assertSame('/api/gate/access-logs', config('central.access_log_path'));
        $this->assertSame('central', config('central.access_log_auth_header_value'));
        $this->assertSame('fake', config('central.outbox_driver'));
        $this->assertSame('22:10', config('central.outbox_daily_time'));
        // teto do servidor central: batch nunca passa de 500, mesmo se o env pedir mais.
        $this->assertSame(500, config('central.outbox_batch_size'));
        $this->assertLessThanOrEqual(500, config('central.outbox_batch_size'));
    }
}
