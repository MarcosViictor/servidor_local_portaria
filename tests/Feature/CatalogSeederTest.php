<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_mirror_with_all_six_entity_types(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('portarias', 2);
        $this->assertDatabaseCount('access_groups', 2);
        $this->assertDatabaseCount('vehicles', 2);
        $this->assertDatabaseCount('group_gate_links', 3);
        $this->assertDatabaseCount('tag_group_links', 2);
        $this->assertDatabaseCount('group_schedules', 6);
        $this->assertDatabaseHas('tag_group_links', ['tag_code' => 'TAG-0001']);
        $this->assertDatabaseHas('group_schedules', ['weekday' => 'monday', 'start_time' => '06:00']);
        $this->assertDatabaseHas('sync_runs', ['status' => 'success']);
    }
}
