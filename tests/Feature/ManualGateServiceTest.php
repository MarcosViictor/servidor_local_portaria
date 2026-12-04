<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateOpenException;
use App\Services\Access\ManualGateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ManualGateServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(FakeRaspberryGateClient $fake): ManualGateService
    {
        $this->app->instance(RaspberryGateClient::class, $fake);

        return $this->app->make(ManualGateService::class);
    }

    public function test_sucesso_comanda_pi_e_loga_allowed(): void
    {
        $fake = new FakeRaspberryGateClient;

        $ok = $this->service($fake)->open('Caroline', 1);

        $this->assertTrue($ok);
        $this->assertSame([1], $fake->opened);
        $this->assertDatabaseHas('access_records', [
            'operator' => 'Caroline',
            'portaria_external_id' => 1,
            'decision' => 'allowed',
            'type' => 'manual',
        ]);
    }

    public function test_falha_loga_denied_e_registra_log_error(): void
    {
        Log::shouldReceive('error')->once()->with('Falha ao comandar abertura manual do portão', \Mockery::type('array'));
        $fake = new FakeRaspberryGateClient;
        $fake->failWith(new GateOpenException('pi offline'));

        $ok = $this->service($fake)->open('Caroline', 1);

        $this->assertFalse($ok);
        $this->assertDatabaseHas('access_records', [
            'operator' => 'Caroline',
            'portaria_external_id' => 1,
            'decision' => 'denied',
            'type' => 'manual',
            'deny_reason' => 'falha_raspberry',
        ]);
    }
}
