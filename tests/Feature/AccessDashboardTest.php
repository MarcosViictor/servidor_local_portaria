<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateOpenException;
use App\Livewire\AccessDashboard;
use App\Models\AccessRecord;
use App\Models\Portaria;
use App\Models\Staff;
use App\Models\TagGroupLink;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccessDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function portaria(int $externalId, string $name): void
    {
        Portaria::upsert(
            [['external_id' => $externalId, 'name' => $name, 'description' => null, 'active' => true, 'synced_at' => now()]],
            ['external_id'],
            ['name', 'description', 'active', 'synced_at']
        );
    }

    public function test_dashboard_requires_auth(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_operator_sees_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Acessos recentes')
            ->assertSee('Abrir portão');
    }

    public function test_open_button_is_enabled(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')
            ->assertSee('wire:click="openGate"', false)
            ->assertDontSee('Disponível na MVP-3');
    }

    public function test_records_are_ordered_by_decided_at_desc(): void
    {
        $this->portaria(1, 'Portaria Principal');

        AccessRecord::create([
            'tag_code' => 'OLD', 'portaria_external_id' => 1, 'decision' => 'allowed',
            'type' => 'tag', 'decided_at' => now()->subHour(),
        ]);
        AccessRecord::create([
            'tag_code' => 'NEW', 'portaria_external_id' => 1, 'decision' => 'allowed',
            'type' => 'tag', 'decided_at' => now(),
        ]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertSeeInOrder(['NEW', 'OLD']);
    }

    public function test_lists_who_passed_when_and_whether_it_was_allowed(): void
    {
        Staff::upsert([['external_id' => 5, 'name' => 'Maria Aparecida Lima', 'synced_at' => now()]], ['external_id'], ['name', 'synced_at']);
        Vehicle::upsert([['external_id' => 10, 'name' => 'Fiat Strada', 'license_plate' => 'QOP-4E21', 'model' => 'Strada', 'synced_at' => now()]],
            ['external_id'], ['name', 'license_plate', 'model', 'synced_at']);
        TagGroupLink::upsert([
            ['external_id' => 100, 'binding_type' => 'staff', 'staff_external_id' => 5, 'vehicle_external_id' => null, 'group_external_id' => 1, 'tag_code' => 'TAG-STAFF', 'active' => true, 'synced_at' => now()],
            ['external_id' => 101, 'binding_type' => 'vehicle', 'staff_external_id' => null, 'vehicle_external_id' => 10, 'group_external_id' => 1, 'tag_code' => 'TAG-CAR', 'active' => true, 'synced_at' => now()],
        ], ['external_id'], ['binding_type', 'staff_external_id', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'synced_at']);

        AccessRecord::create(['tag_code' => 'TAG-STAFF', 'tag_group_link_external_id' => 100, 'portaria_external_id' => 1,
            'decision' => 'allowed', 'type' => 'tag', 'decided_at' => now()->setTime(7, 12)]);
        AccessRecord::create(['tag_code' => 'TAG-CAR', 'tag_group_link_external_id' => 101, 'portaria_external_id' => 1,
            'decision' => 'denied', 'type' => 'tag', 'decided_at' => now()->setTime(6, 28)]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertSeeInOrder(['Maria Aparecida Lima', 'TAG-STAFF', now()->format('d/m/Y').' 07:12', 'Liberado'])
            ->assertSeeInOrder(['Fiat Strada', 'QOP-4E21', 'TAG-CAR', now()->format('d/m/Y').' 06:28', 'Negado']);
    }

    public function test_shows_empty_state_when_no_records(): void
    {
        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertSee('Nenhum acesso registrado ainda');
    }

    public function test_open_gate_success_flashes_and_logs_allowed(): void
    {
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $this->app->instance(RaspberryGateClient::class, $fake);

        Livewire::actingAs(User::factory()->create());

        // Nota: Livewire limpa a flash de sessão logo após uma resposta de
        // componente que não redireciona (SupportRedirects), então o flash
        // não sobrevive para ser lido via assertSessionHas após o ->call().
        // A mensagem, porém, já está presente no HTML re-renderizado desta
        // mesma resposta, que é o que o usuário efetivamente vê.
        Livewire::test(AccessDashboard::class)
            ->call('openGate')
            ->assertSee('Portão acionado.');

        $this->assertSame([1], $fake->opened);
        $this->assertDatabaseHas('access_records', [
            'portaria_external_id' => 1,
            'decision' => 'allowed',
            'type' => 'manual',
        ]);
    }

    public function test_open_gate_failure_flashes_error_and_logs_denied(): void
    {
        config(['central.portaria_id' => 1]);
        $fake = new FakeRaspberryGateClient;
        $fake->failWith(new GateOpenException('pi offline'));
        $this->app->instance(RaspberryGateClient::class, $fake);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->call('openGate')
            ->assertSee('Falha ao abrir o portão. Tente novamente.');

        $this->assertDatabaseHas('access_records', [
            'portaria_external_id' => 1,
            'decision' => 'denied',
            'type' => 'manual',
            'deny_reason' => 'falha_raspberry',
        ]);
    }

    private function seedFilterable(): void
    {
        Staff::upsert([['external_id' => 5, 'name' => 'Maria Aparecida Lima', 'synced_at' => now()]], ['external_id'], ['name', 'synced_at']);
        Vehicle::upsert([['external_id' => 10, 'name' => 'Fiat Strada', 'license_plate' => 'QOP-4E21', 'model' => 'Strada', 'synced_at' => now()]],
            ['external_id'], ['name', 'license_plate', 'model', 'synced_at']);
        TagGroupLink::upsert([
            ['external_id' => 100, 'binding_type' => 'staff', 'staff_external_id' => 5, 'vehicle_external_id' => null, 'group_external_id' => 1, 'tag_code' => 'TAG-STAFF', 'active' => true, 'synced_at' => now()],
            ['external_id' => 101, 'binding_type' => 'vehicle', 'staff_external_id' => null, 'vehicle_external_id' => 10, 'group_external_id' => 1, 'tag_code' => 'TAG-CAR', 'active' => true, 'synced_at' => now()],
        ], ['external_id'], ['binding_type', 'staff_external_id', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'synced_at']);

        AccessRecord::create(['tag_code' => 'TAG-STAFF', 'tag_group_link_external_id' => 100, 'portaria_external_id' => 1,
            'decision' => 'allowed', 'type' => 'tag', 'decided_at' => '2026-09-30 07:12:00']);
        AccessRecord::create(['tag_code' => 'TAG-CAR', 'tag_group_link_external_id' => 101, 'portaria_external_id' => 1,
            'decision' => 'allowed', 'type' => 'tag', 'decided_at' => '2026-09-29 06:28:00']);
        AccessRecord::create(['tag_code' => null, 'operator' => 'Porteiro Joaquim', 'portaria_external_id' => 1,
            'decision' => 'allowed', 'type' => 'manual', 'decided_at' => '2026-09-29 10:00:00']);
    }

    public function test_search_by_staff_name(): void
    {
        $this->seedFilterable();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->set('search', 'maria')
            ->assertSee('Maria Aparecida Lima')
            ->assertDontSee('Fiat Strada')
            ->assertDontSee('Porteiro Joaquim')
            ->assertSee('1 acesso');
    }

    public function test_search_by_vehicle_plate_and_by_operator(): void
    {
        $this->seedFilterable();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->set('search', 'QOP')
            ->assertSee('Fiat Strada')
            ->assertDontSee('Maria Aparecida Lima')
            ->set('search', 'Joaquim')
            ->assertSee('Porteiro Joaquim')
            ->assertDontSee('Fiat Strada');
    }

    public function test_filter_by_date_and_clear(): void
    {
        $this->seedFilterable();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->set('date', '2026-09-29')
            ->assertSee('Fiat Strada')
            ->assertSee('Porteiro Joaquim')
            ->assertDontSee('Maria Aparecida Lima')
            ->assertSee('2 acessos')
            ->set('search', 'ninguém')
            ->assertSee('Nenhum acesso encontrado')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('date', '')
            ->assertSee('3 acessos');
    }

    public function test_calendar_marks_days_with_accesses_in_the_last_year(): void
    {
        $row = fn (string $at) => AccessRecord::create(['tag_code' => 'X', 'portaria_external_id' => 1,
            'decision' => 'allowed', 'type' => 'tag', 'decided_at' => $at]);
        $row(now()->subDays(2)->setTime(7, 0)->toDateTimeString());
        $row(now()->subDays(2)->setTime(9, 0)->toDateTimeString());
        $row(now()->subYears(2)->toDateTimeString());

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertViewHas('markedDays', [now()->subDays(2)->toDateString()]);
    }

    public function test_linha_negada_mostra_o_motivo_e_liberada_nao(): void
    {
        $this->portaria(1, 'Portaria Principal');

        AccessRecord::create([
            'tag_code' => 'VENCIDA', 'portaria_external_id' => 1, 'decision' => 'denied',
            'type' => 'tag', 'deny_reason' => 'tag_expired', 'decided_at' => now(),
        ]);
        AccessRecord::create([
            'tag_code' => null, 'portaria_external_id' => 1, 'decision' => 'denied',
            'type' => 'manual', 'operator' => 'Fulano', 'deny_reason' => 'falha_raspberry',
            'decided_at' => now()->subMinute(),
        ]);
        AccessRecord::create([
            'tag_code' => 'OK', 'portaria_external_id' => 1, 'decision' => 'allowed',
            'type' => 'tag', 'decided_at' => now()->subMinutes(2),
        ]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertSee('Tag expirada')
            ->assertSee('Falha ao acionar o portão')
            ->assertDontSee('Tag não cadastrada');
    }

    public function test_visitante_aparece_pelo_nome_e_placa(): void
    {
        $this->portaria(1, 'Portaria Principal');
        TagGroupLink::upsert([
            ['external_id' => 200, 'binding_type' => 'visitor', 'staff_external_id' => null, 'vehicle_external_id' => null,
                'group_external_id' => 1, 'tag_code' => 'VIS-01', 'visitor_name' => 'João Visitante',
                'license_plate' => 'ABC1D23', 'active' => true, 'synced_at' => now()],
        ], ['external_id'], ['binding_type', 'group_external_id', 'tag_code', 'visitor_name', 'license_plate', 'active', 'synced_at']);

        AccessRecord::create(['tag_code' => 'VIS-01', 'tag_group_link_external_id' => 200, 'portaria_external_id' => 1,
            'decision' => 'denied', 'type' => 'tag', 'deny_reason' => 'tag_expired', 'decided_at' => now()]);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(AccessDashboard::class)
            ->assertSeeInOrder(['João Visitante', 'ABC1D23', 'VIS-01', 'Negado', 'Tag expirada']);
    }
}
