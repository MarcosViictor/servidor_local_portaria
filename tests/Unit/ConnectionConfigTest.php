<?php

namespace Tests\Unit;

use App\Gate\ConnectionConfig;
use App\Models\ConnectionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConnectionConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'central.portaria_id' => 1,
            'central.base_url' => 'https://env-central:8000',
            'raspberry.host' => 'env-host:8080',
            'raspberry.secret' => 'env-secret',
            'raspberry.driver' => 'fake',
            'raspberry.open_path' => '/open',
            'raspberry.timeout_seconds' => 5,
        ]);
    }

    public function test_raspberry_usa_host_do_banco_quando_preenchido(): void
    {
        ConnectionSettings::current()->update(['raspberry_host' => 'db-host:9000']);

        $c = ConnectionConfig::raspberry();

        $this->assertSame('db-host:9000', $c['host']);        // do banco
        $this->assertSame('env-secret', $c['secret']);        // sempre .env
        $this->assertSame('fake', $c['driver']);              // sempre .env
        $this->assertSame('/open', $c['open_path']);          // sempre .env
        $this->assertSame(5, $c['timeout_seconds']);          // sempre .env
    }

    public function test_raspberry_host_cai_no_env_quando_banco_vazio_ou_nulo(): void
    {
        ConnectionSettings::current()->update(['raspberry_host' => '']); // string vazia

        $this->assertSame('env-host:8080', ConnectionConfig::raspberry()['host']);

        ConnectionSettings::current()->update(['raspberry_host' => null]); // null

        $this->assertSame('env-host:8080', ConnectionConfig::raspberry()['host']);
    }

    public function test_central_base_url_usa_o_banco_quando_preenchido(): void
    {
        ConnectionSettings::current()->update(['central_base_url' => 'https://db-central:9000']);

        $this->assertSame('https://db-central:9000', ConnectionConfig::centralBaseUrl());
    }

    public function test_central_base_url_cai_no_env_quando_vazio_ou_nulo(): void
    {
        ConnectionSettings::current()->update(['central_base_url' => '']);
        $this->assertSame('https://env-central:8000', ConnectionConfig::centralBaseUrl());

        ConnectionSettings::current()->update(['central_base_url' => null]);
        $this->assertSame('https://env-central:8000', ConnectionConfig::centralBaseUrl());
    }

    public function test_config_de_outra_portaria_nao_afeta(): void
    {
        ConnectionSettings::forPortaria(2)->update([
            'raspberry_host' => 'outra:1111', 'central_base_url' => 'https://outra:2222',
        ]);

        $this->assertSame('env-host:8080', ConnectionConfig::raspberry()['host']);
        $this->assertSame('https://env-central:8000', ConnectionConfig::centralBaseUrl());
    }

    public function test_fallback_quando_tabela_ausente(): void
    {
        Schema::drop('connection_settings');

        $this->assertSame('env-host:8080', ConnectionConfig::raspberry()['host']);
        $this->assertSame('https://env-central:8000', ConnectionConfig::centralBaseUrl());
    }
}
