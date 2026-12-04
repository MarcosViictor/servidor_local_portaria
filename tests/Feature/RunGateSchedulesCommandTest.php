<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Models\GateEvent;
use App\Models\GateSchedule;
use App\Services\Access\EventAutomationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RunGateSchedulesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_comando_dispara_o_servico(): void
    {
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $fake);

        // Janela cobrindo o dia inteiro no dia de hoje → sempre "devida" agora.
        GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'Diária',
            'start_time' => '00:00', 'end_time' => '23:59',
            'weekdays' => [now()->isoWeekday()], 'active' => true,
        ]);

        $this->artisan('portaria:run-gate-schedules')->assertSuccessful();

        $this->assertNotEmpty($fake->opened);
        $this->assertSame(now()->toDateString(), GateSchedule::first()->last_opened_on->toDateString());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_comando_aplica_o_evento_em_curso(): void
    {
        Carbon::setTestNow('2026-10-18 12:00:00'); // meio-dia: a janela não cruza a meia-noite
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $fake);

        GateEvent::create([
            'external_id' => 70, 'name' => 'Formatura', 'date' => '2026-10-18',
            'start_time' => '11:59', 'end_time' => '13:00', 'removed' => false,
        ]);

        $this->artisan('portaria:run-gate-schedules')->assertSuccessful();

        $this->assertSame([false], $fake->automationCalls);
    }

    public function test_falha_nos_eventos_nao_impede_as_janelas(): void
    {
        Carbon::setTestNow('2026-10-18 12:00:00');
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $fake);
        $this->mock(EventAutomationService::class)
            ->shouldReceive('run')->andThrow(new RuntimeException('banco indisponível'));
        GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'Almoço', 'start_time' => '12:00', 'end_time' => '13:00',
            'weekdays' => [Carbon::now()->isoWeekday()], 'active' => true,
        ]);

        $this->artisan('portaria:run-gate-schedules')->assertSuccessful();

        $this->assertSame([1], $fake->opened);
    }
}
