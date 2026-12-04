<?php

namespace Tests\Feature;

use App\Outbox\Clients\FakeAccessLogClient;
use App\Outbox\Clients\HttpAccessLogClient;
use App\Outbox\Contracts\AccessLogClient;
use Tests\TestCase;

class OutboxBindingTest extends TestCase
{
    public function test_binds_http_client_when_driver_is_http(): void
    {
        config([
            'central.outbox_driver' => 'http',
            'central.base_url' => 'https://central.example.com',
            'central.access_log_path' => '/api/gate/access-logs',
            'central.access_log_auth_header_value' => 'central',
            'central.portaria_id' => 7,
        ]);
        $this->app->forgetInstance(AccessLogClient::class);

        $this->assertInstanceOf(HttpAccessLogClient::class, $this->app->make(AccessLogClient::class));
    }

    public function test_binds_fake_client_by_default(): void
    {
        config(['central.outbox_driver' => 'fake']);
        $this->app->forgetInstance(AccessLogClient::class);

        $this->assertInstanceOf(FakeAccessLogClient::class, $this->app->make(AccessLogClient::class));
    }
}
