<?php

namespace Tests\Feature;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class SyncCatalogCommandTest extends TestCase
{
    use RefreshDatabase;

    private function bindFake(): FakeCatalogClient
    {
        $snapshot = new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-11T12:00:00Z'),
            gates: [['external_id' => 1, 'name' => 'Principal', 'description' => null, 'active' => true]],
            groups: [],
            vehicles: [],
            staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [],
        );
        $fake = new FakeCatalogClient($snapshot);
        $this->app->instance(CatalogClient::class, $fake);

        return $fake;
    }

    public function test_command_runs_sync_and_returns_zero(): void
    {
        $this->bindFake();

        $this->artisan('portaria:sync')->assertExitCode(0);

        $this->assertDatabaseHas('portarias', ['external_id' => 1]);
        $this->assertDatabaseHas('sync_runs', ['status' => 'success']);
    }

    public function test_full_com_yes_remove_sem_perguntar(): void
    {
        $this->bindFake();
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday',
            'start_time' => '08:00', 'end_time' => '18:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('portaria:sync --full --yes')->assertExitCode(0);

        $this->assertDatabaseMissing('group_schedules', ['external_id' => 15]);
    }

    public function test_full_pergunta_antes_de_remover_e_respeita_o_nao(): void
    {
        $this->bindFake();
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday',
            'start_time' => '08:00', 'end_time' => '18:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('portaria:sync --full')
            ->expectsConfirmation('Remover esses registros da portaria?', 'no')
            ->assertExitCode(0);

        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
    }

    public function test_avisa_quando_o_servidor_central_nao_devolve_grupos_para_a_portaria(): void
    {
        $this->bindFake();

        $this->artisan('portaria:sync')
            ->expectsOutputToContain('O servidor central não devolveu nenhum grupo para a portaria')
            ->assertExitCode(0);
    }

    public function test_command_returns_nonzero_on_failure(): void
    {
        $fake = $this->bindFake();
        $fake->failWith(new RuntimeException('boom'));

        $this->artisan('portaria:sync')->assertExitCode(1);

        $this->assertDatabaseHas('sync_runs', ['status' => 'error']);
    }
}
