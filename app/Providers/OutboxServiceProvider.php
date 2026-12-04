<?php

namespace App\Providers;

use App\Outbox\Clients\FakeAccessLogClient;
use App\Outbox\Clients\HttpAccessLogClient;
use App\Outbox\Contracts\AccessLogClient;
use Illuminate\Support\ServiceProvider;

class OutboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AccessLogClient::class, function ($app) {
            $config = $app['config']['central'];

            if (($config['outbox_driver'] ?? 'fake') === 'http') {
                return new HttpAccessLogClient(
                    baseUrl: $config['base_url'],
                    accessLogPath: $config['access_log_path'],
                    authHeaderValue: $config['access_log_auth_header_value'],
                    portariaId: $config['portaria_id'],
                );
            }

            return new FakeAccessLogClient;
        });
    }
}
