<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Clients\HttpRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Models\ConnectionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaspberryServiceProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_fake_client_by_default(): void
    {
        config(['raspberry.driver' => 'fake']);

        $this->assertInstanceOf(
            FakeRaspberryGateClient::class,
            $this->app->make(RaspberryGateClient::class),
        );
    }

    public function test_resolves_http_client_when_driver_is_http(): void
    {
        config([
            'raspberry.driver' => 'http',
            'raspberry.host' => '192.168.0.50:8080',
            'raspberry.open_path' => '/open',
            'raspberry.secret' => null,
            'raspberry.timeout_seconds' => 5,
        ]);

        $this->assertInstanceOf(
            HttpRaspberryGateClient::class,
            $this->app->make(RaspberryGateClient::class),
        );
    }

    public function test_driver_vem_do_env_e_host_do_banco(): void
    {
        // driver não é mais editável no banco (só .env); host do banco sobrepõe o .env.
        config(['central.portaria_id' => 1, 'raspberry.driver' => 'http',
            'raspberry.host' => 'env:8080', 'raspberry.open_path' => '/open',
            'raspberry.secret' => null, 'raspberry.timeout_seconds' => 5]);

        ConnectionSettings::current()->update(['raspberry_host' => 'db:9000']);
        $this->app->forgetInstance(RaspberryGateClient::class);

        $this->assertInstanceOf(
            HttpRaspberryGateClient::class,
            $this->app->make(RaspberryGateClient::class),
        );
    }
}
