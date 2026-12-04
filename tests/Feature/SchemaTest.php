<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_mirror_and_support_tables_exist(): void
    {
        foreach ([
            'portarias' => ['external_id', 'name', 'description', 'active', 'synced_at', 'removed'],
            'access_groups' => ['external_id', 'name', 'description', 'active', 'synced_at', 'removed'],
            'tags' => ['external_id', 'code', 'active', 'synced_at'],
            'tag_bindings' => ['external_id', 'tag_external_id', 'binding_type', 'staff_external_id', 'vehicle_external_id', 'active', 'synced_at'],
            'tag_vehicle_profiles' => ['external_id', 'tag_binding_external_id', 'license_plate', 'model', 'brand', 'color', 'notes', 'synced_at'],
            'access_records' => ['tag_code', 'portaria_external_id', 'tag_binding_external_id', 'tag_group_link_external_id', 'decision', 'type', 'operator', 'decided_at', 'sent_to_central_at'],
            'sync_runs' => ['status', 'started_at', 'finished_at', 'updated_since', 'synced_through', 'counts', 'error_message'],
            'vehicles' => ['external_id', 'name', 'license_plate', 'model', 'synced_at', 'removed'],
            'staff' => ['external_id', 'name', 'removed', 'synced_at'],
            'group_gate_links' => ['external_id', 'group_external_id', 'gate_external_id', 'synced_at', 'removed'],
            'tag_group_links' => ['external_id', 'binding_type', 'vehicle_external_id', 'staff_external_id', 'visitor_name', 'group_external_id', 'tag_code', 'active', 'starts_on', 'expires_on', 'license_plate', 'model', 'brand', 'color', 'notes', 'synced_at', 'removed'],
            'group_schedules' => ['external_id', 'group_external_id', 'weekday', 'start_time', 'end_time', 'synced_at', 'removed'],
        ] as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "tabela {$table} não existe");
            $this->assertTrue(Schema::hasColumns($table, $columns), "colunas faltando em {$table}");
        }
    }
}
