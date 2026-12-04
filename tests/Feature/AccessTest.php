<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private int $portariaExternalId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        config(['central.portaria_id' => $this->portariaExternalId]);
        DB::table('portarias')->insert([
            'external_id' => $this->portariaExternalId, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Carbon::setTestNow('2000-01-01 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sem_tag_code_retorna_422_sem_log(): void
    {
        $response = $this->postJson('/api/raspberry/access', []);

        $response->assertStatus(422);
        $this->assertDatabaseCount('access_records', 0);
    }

    public function test_tag_desconhecida_retorna_denied_com_log(): void
    {
        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG_INEXISTENTE']);

        $response->assertStatus(200)->assertExactJson([
            'decision' => 'denied',
            'open' => false,
            'reason' => 'tag_unknown',
        ]);
        $this->assertDatabaseHas('access_records', [
            'tag_code' => 'TAG_INEXISTENTE',
            'decision' => 'denied',
            'deny_reason' => 'tag_unknown',
        ]);
    }

    public function test_portaria_nao_permitida_retorna_denied_com_log(): void
    {
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)->assertExactJson([
            'decision' => 'denied',
            'open' => false,
            'reason' => 'gate_not_allowed',
        ]);
        $this->assertDatabaseHas('access_records', ['deny_reason' => 'gate_not_allowed']);
    }

    public function test_fora_do_horario_retorna_denied_com_log(): void
    {
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => $this->portariaExternalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => (string) now()->dayOfWeek,
            'start_time' => '00:00',
            'end_time' => '00:01',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)->assertExactJson([
            'decision' => 'denied',
            'open' => false,
            'reason' => 'out_of_schedule',
        ]);
        $this->assertDatabaseHas('access_records', ['deny_reason' => 'out_of_schedule']);
    }

    public function test_grupo_com_horario_so_em_outro_dia_nega_out_of_schedule(): void
    {
        // now() = sábado 2000-01-01 (dayOfWeek = 6). O grupo só tem janela no
        // domingo (weekday '0', numérico como o servidor central envia). Como o grupo TEM
        // horários mas nenhum para hoje, deve negar — não liberar 24/7.
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => $this->portariaExternalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => '0', // domingo
            'start_time' => '00:00',
            'end_time' => '23:59',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)->assertExactJson([
            'decision' => 'denied',
            'open' => false,
            'reason' => 'out_of_schedule',
        ]);
        $this->assertDatabaseHas('access_records', ['deny_reason' => 'out_of_schedule']);
    }

    public function test_dentro_do_horario_retorna_allowed_com_log(): void
    {
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => $this->portariaExternalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => (string) now()->dayOfWeek,
            'start_time' => '00:00',
            'end_time' => '23:59',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)
            ->assertExactJson(['decision' => 'allowed', 'open' => true]);
        $this->assertDatabaseHas('access_records', [
            'decision' => 'allowed',
            'deny_reason' => null,
        ]);
    }

    public function test_sem_horario_definido_retorna_allowed_com_log(): void
    {
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => $this->portariaExternalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)->assertJson(['decision' => 'allowed', 'open' => true]);
        $this->assertDatabaseHas('access_records', ['decision' => 'allowed']);
    }

    public function test_portaria_nao_configurada_nega_acesso(): void
    {
        // Instância sem CENTRAL_PORTARIA_ID → config('central.portaria_id') = 0 (fail-closed).
        // Mesmo com tag conhecida e vínculo de portaria válido para a portaria 1, nega.
        config(['central.portaria_id' => 0]);

        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => $this->portariaExternalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/raspberry/access', ['tag_code' => 'TAG001']);

        $response->assertStatus(200)->assertExactJson([
            'decision' => 'denied',
            'open' => false,
            'reason' => 'gate_not_allowed',
        ]);
        $this->assertDatabaseHas('access_records', [
            'portaria_external_id' => 0,
            'deny_reason' => 'gate_not_allowed',
        ]);
    }
}
