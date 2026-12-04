<?php

namespace Tests\Unit;

use App\Models\ConnectionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectionSettingsModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_cria_e_retorna_a_linha_da_portaria(): void
    {
        config(['central.portaria_id' => 1]);

        $a = ConnectionSettings::current();
        $b = ConnectionSettings::current();

        $this->assertSame(1, $a->portaria_external_id);
        $this->assertSame($a->id, $b->id); // não duplica
        $this->assertSame(1, ConnectionSettings::count());
    }

    public function test_persiste_raspberry_host_e_central_base_url(): void
    {
        config(['central.portaria_id' => 1]);

        ConnectionSettings::current()->update([
            'raspberry_host' => '192.168.0.101:8080',
            'central_base_url' => 'https://192.168.0.100:8000',
        ]);

        $this->assertDatabaseHas('connection_settings', [
            'portaria_external_id' => 1,
            'raspberry_host' => '192.168.0.101:8080',
            'central_base_url' => 'https://192.168.0.100:8000',
        ]);
    }
}
