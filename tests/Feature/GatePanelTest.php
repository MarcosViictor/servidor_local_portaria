<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Livewire\GatePanel;
use App\Models\AccessRecord;
use App\Models\GateSchedule;
use App\Models\Staff;
use App\Models\TagGroupLink;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GatePanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_portaria_requires_auth(): void
    {
        $this->get('/portaria')->assertRedirect('/login');
    }

    public function test_renders_layout_with_unknown_gate_state(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/portaria')
            ->assertOk()
            ->assertSee('Abrir portão')
            ->assertSee('Tempo máximo aberto')
            ->assertSee('Sensores')
            ->assertSee('Fechamento automático')
            ->assertSee('Sem leitura')
            ->assertSee('Nenhum agendamento para hoje.')
            ->assertSee('Nenhum acesso registrado ainda');
    }

    public function test_lists_only_todays_active_schedules(): void
    {
        config(['central.portaria_id' => 1]);
        $today = now()->isoWeekday();
        $other = $today % 7 + 1;

        GateSchedule::create(['portaria_external_id' => 1, 'name' => 'Entrada turno', 'start_time' => '06:00', 'end_time' => '06:30', 'weekdays' => [$today], 'active' => true]);
        GateSchedule::create(['portaria_external_id' => 1, 'name' => 'Outro dia', 'start_time' => '07:00', 'end_time' => '07:30', 'weekdays' => [$other], 'active' => true]);
        GateSchedule::create(['portaria_external_id' => 1, 'name' => 'Desligado', 'start_time' => '08:00', 'end_time' => '08:30', 'weekdays' => [$today], 'active' => false]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(GatePanel::class)
            ->assertSee('Entrada turno')
            ->assertSee('data-open="06:00"', false)
            ->assertDontSee('Outro dia')
            ->assertDontSee('Desligado');
    }

    public function test_recent_accesses_resolve_staff_vehicle_manual_and_unknown_tag(): void
    {
        Staff::upsert([['external_id' => 5, 'name' => 'Maria Aparecida Lima', 'synced_at' => now()]], ['external_id'], ['name', 'synced_at']);
        Vehicle::upsert([['external_id' => 10, 'name' => 'Fiat Strada', 'license_plate' => 'QOP-4E21', 'model' => 'Strada', 'synced_at' => now()]],
            ['external_id'], ['name', 'license_plate', 'model', 'synced_at']);
        TagGroupLink::upsert([
            ['external_id' => 100, 'binding_type' => 'staff', 'staff_external_id' => 5, 'vehicle_external_id' => null, 'group_external_id' => 1, 'tag_code' => 'TAG-STAFF', 'active' => true, 'synced_at' => now()],
            ['external_id' => 101, 'binding_type' => 'vehicle', 'staff_external_id' => null, 'vehicle_external_id' => 10, 'group_external_id' => 1, 'tag_code' => 'TAG-CAR', 'active' => true, 'synced_at' => now()],
        ], ['external_id'], ['binding_type', 'staff_external_id', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'synced_at']);

        $row = fn (array $attrs) => AccessRecord::create($attrs + ['portaria_external_id' => 1, 'decision' => 'allowed', 'type' => 'tag']);
        $row(['tag_code' => 'TAG-STAFF', 'tag_group_link_external_id' => 100, 'decided_at' => now()->subMinutes(4)]);
        $row(['tag_code' => 'TAG-CAR', 'tag_group_link_external_id' => 101, 'decided_at' => now()->subMinutes(3)]);
        $row(['tag_code' => null, 'type' => 'manual', 'operator' => 'Admin', 'decided_at' => now()->subMinutes(2)]);
        $row(['tag_code' => 'E2801170DEAD', 'decision' => 'denied', 'decided_at' => now()->subMinute()]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(GatePanel::class)
            ->assertSeeInOrder(['Tag sem cadastro', 'E2801170DEAD', 'Abertura manual', 'Admin', 'Fiat Strada', 'QOP-4E21', 'Maria Aparecida Lima'])
            ->assertSeeHtml('title="Negado"');
    }

    public function test_open_gate_logs_manual_access(): void
    {
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $fake);

        Livewire::actingAs(User::factory()->create(['name' => 'Porteiro']));

        Livewire::test(GatePanel::class)
            ->call('openGate')
            ->assertSee('Portão acionado.')
            ->assertSee('Abertura manual');

        $this->assertSame([1], $fake->opened);
    }
}
