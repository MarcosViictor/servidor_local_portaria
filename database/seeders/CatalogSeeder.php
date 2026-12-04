<?php

namespace Database\Seeders;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use App\Catalog\SyncCatalogService;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $snapshot = new CatalogSnapshot(
            generatedAt: now(),
            gates: [
                ['external_id' => 1, 'name' => 'Portaria Principal', 'description' => null, 'active' => true],
                ['external_id' => 2, 'name' => 'Portaria de Cargas', 'description' => null, 'active' => true],
            ],
            groups: [
                ['external_id' => 1, 'name' => 'Funcionários', 'description' => null, 'active' => true],
                ['external_id' => 2, 'name' => 'Fornecedores', 'description' => null, 'active' => true],
            ],
            vehicles: [
                ['external_id' => 10, 'name' => 'Empilhadeira 01', 'license_plate' => 'EMP-0001', 'model' => 'Toyota 8FGU25'],
                ['external_id' => 11, 'name' => 'Caminhão Frota A', 'license_plate' => 'ABC-1234', 'model' => 'Mercedes Atego'],
            ],
            staff: [],
            groupGateLinks: [
                ['external_id' => 1, 'group_external_id' => 1, 'gate_external_id' => 1],
                ['external_id' => 2, 'group_external_id' => 1, 'gate_external_id' => 2],
                ['external_id' => 3, 'group_external_id' => 2, 'gate_external_id' => 1],
            ],
            tagGroupLinks: [
                ['external_id' => 100, 'binding_type' => 'vehicle', 'vehicle_external_id' => 10, 'group_external_id' => 1, 'tag_code' => 'TAG-0001', 'active' => true],
                ['external_id' => 101, 'binding_type' => 'vehicle', 'vehicle_external_id' => 11, 'group_external_id' => 2, 'tag_code' => 'TAG-0002', 'active' => true],
            ],
            schedules: [
                ['external_id' => 1, 'group_external_id' => 1, 'weekday' => 'monday', 'start_time' => '06:00', 'end_time' => '18:00'],
                ['external_id' => 2, 'group_external_id' => 1, 'weekday' => 'tuesday', 'start_time' => '06:00', 'end_time' => '18:00'],
                ['external_id' => 3, 'group_external_id' => 1, 'weekday' => 'wednesday', 'start_time' => '06:00', 'end_time' => '18:00'],
                ['external_id' => 4, 'group_external_id' => 1, 'weekday' => 'thursday', 'start_time' => '06:00', 'end_time' => '18:00'],
                ['external_id' => 5, 'group_external_id' => 1, 'weekday' => 'friday', 'start_time' => '06:00', 'end_time' => '18:00'],
                ['external_id' => 6, 'group_external_id' => 2, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '17:00'],
            ],
        );

        app()->instance(CatalogClient::class, new FakeCatalogClient($snapshot));

        app(SyncCatalogService::class)->sync();
    }
}
