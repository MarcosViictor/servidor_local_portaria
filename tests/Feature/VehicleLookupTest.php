<?php

namespace Tests\Feature;

use App\Livewire\VehicleLookup;
use App\Models\AccessGroup;
use App\Models\GroupGateLink;
use App\Models\Portaria;
use App\Models\TagGroupLink;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleLookupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Semeia um veículo liberado: portaria + grupo + vínculo grupo↔portaria +
     * veículo + vínculo veículo↔grupo (tag). Usa upsert para driblar o read-only.
     */
    private function seedReleasedVehicle(): void
    {
        Portaria::upsert([['external_id' => 1, 'name' => 'Portaria Principal', 'active' => true, 'synced_at' => now()]],
            ['external_id'], ['name', 'active', 'synced_at']);
        AccessGroup::upsert([['external_id' => 1, 'name' => 'Fornecedores', 'active' => true, 'synced_at' => now()]],
            ['external_id'], ['name', 'active', 'synced_at']);
        GroupGateLink::upsert([['external_id' => 1, 'group_external_id' => 1, 'gate_external_id' => 1, 'synced_at' => now()]],
            ['external_id'], ['group_external_id', 'gate_external_id', 'synced_at']);
        Vehicle::upsert([['external_id' => 10, 'name' => 'Caminhão Frota A', 'license_plate' => 'ABC-1234', 'model' => 'Atego', 'synced_at' => now()]],
            ['external_id'], ['name', 'license_plate', 'model', 'synced_at']);
        TagGroupLink::upsert([['external_id' => 100, 'binding_type' => 'vehicle', 'vehicle_external_id' => 10, 'group_external_id' => 1, 'tag_code' => 'TAG-0001', 'active' => true, 'synced_at' => now()]],
            ['external_id'], ['binding_type', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'synced_at']);
    }

    public function test_vehicles_page_requires_auth(): void
    {
        $this->get('/veiculos')->assertRedirect('/login');
    }

    public function test_authenticated_operator_sees_the_page_with_nav(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/veiculos')
            ->assertOk()
            ->assertSee('Veículos liberados')
            ->assertSee('Acessos')
            ->assertSee('Buscar por placa')
            ->assertSee('app-nav')
            ->assertSee('app-nav-link active', false);
    }

    public function test_lists_released_vehicle_with_group_and_portarias(): void
    {
        $this->seedReleasedVehicle();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(VehicleLookup::class)
            ->assertSee('ABC-1234')
            ->assertSee('Caminhão Frota A')
            ->assertSee('TAG-0001')
            ->assertSee('Fornecedores')
            ->assertSee('Portaria Principal')
            ->assertSee('Ativo');
    }

    public function test_search_filters_by_plate(): void
    {
        $this->seedReleasedVehicle();
        Vehicle::upsert([['external_id' => 11, 'name' => 'Empilhadeira', 'license_plate' => 'XYZ-9999', 'model' => 'Toyota', 'synced_at' => now()]],
            ['external_id'], ['name', 'license_plate', 'model', 'synced_at']);
        TagGroupLink::upsert([['external_id' => 101, 'binding_type' => 'vehicle', 'vehicle_external_id' => 11, 'group_external_id' => 1, 'tag_code' => 'TAG-0002', 'active' => true, 'synced_at' => now()]],
            ['external_id'], ['binding_type', 'vehicle_external_id', 'group_external_id', 'tag_code', 'active', 'synced_at']);

        Livewire::actingAs(User::factory()->create());

        Livewire::test(VehicleLookup::class)
            ->set('search', 'ABC')
            ->assertSee('ABC-1234')
            ->assertDontSee('XYZ-9999');
    }

    public function test_search_filters_by_tag(): void
    {
        $this->seedReleasedVehicle();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(VehicleLookup::class)
            ->set('search', 'TAG-0001')
            ->assertSee('ABC-1234');
    }

    public function test_empty_state_when_no_match(): void
    {
        $this->seedReleasedVehicle();
        Livewire::actingAs(User::factory()->create());

        Livewire::test(VehicleLookup::class)
            ->set('search', 'inexistente')
            ->assertSee('Nenhum veículo encontrado');
    }
}
