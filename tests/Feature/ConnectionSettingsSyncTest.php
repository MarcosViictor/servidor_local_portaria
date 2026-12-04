<?php

namespace Tests\Feature;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use App\Livewire\ConnectionSettings;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ConnectionSettingsSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['central.portaria_id' => 1]);
        Livewire::actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function bindFake(array $groups = [['external_id' => 2, 'name' => 'Funcionários', 'description' => null, 'active' => true]]): FakeCatalogClient
    {
        $fake = new FakeCatalogClient(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-11T12:00:00Z'),
            gates: [['external_id' => 1, 'name' => 'Principal', 'description' => null, 'active' => true]],
            groups: $groups,
            vehicles: [],
            staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [],
        ));
        $this->app->instance(CatalogClient::class, $fake);

        return $fake;
    }

    private function orphanSchedule(): void
    {
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday',
            'start_time' => '08:00', 'end_time' => '18:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_pergunta_mostra_o_que_seria_removido_sem_gravar_nada(): void
    {
        $this->bindFake();
        $this->orphanSchedule();

        Livewire::test(ConnectionSettings::class)
            ->call('prepareSync')
            ->assertSet('syncPreview.prune', ['schedules' => 1])
            ->assertSee('Horários dos grupos')
            ->assertSee('Sincronizar e remover')
            ->assertSee('Sincronizar sem remover');

        $this->assertDatabaseCount('sync_runs', 0);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
    }

    public function test_sincronizar_e_remover_poda_o_espelho(): void
    {
        $fake = $this->bindFake();
        $this->orphanSchedule();

        Livewire::test(ConnectionSettings::class)
            ->call('prepareSync')
            ->call('runSync', true)
            ->assertSet('syncPreview', null)
            ->assertSee('1 registros que não vieram do servidor central foram removidos.');

        $this->assertNull($fake->lastSince); // carga completa, ignora o watermark
        $this->assertDatabaseMissing('group_schedules', ['external_id' => 15]);
        $this->assertDatabaseHas('portarias', ['external_id' => 1]);
    }

    public function test_sincronizar_sem_remover_mantem_o_que_nao_veio(): void
    {
        $this->bindFake();
        $this->orphanSchedule();

        Livewire::test(ConnectionSettings::class)
            ->call('prepareSync')
            ->call('runSync', false)
            ->assertSee('Sincronização concluída.');

        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
        $this->assertDatabaseHas('sync_runs', ['status' => 'success']);
    }

    public function test_avisa_quando_o_servidor_central_nao_devolve_grupos(): void
    {
        $this->bindFake(groups: []);

        Livewire::test(ConnectionSettings::class)
            ->call('prepareSync')
            ->assertSee('O servidor central não devolveu nenhum grupo para esta portaria.')
            ->assertSee('Nada será removido');
    }

    public function test_servidor_central_fora_do_ar_mostra_erro_e_nao_abre_a_pergunta(): void
    {
        $this->bindFake()->failWith(new RuntimeException('connection refused'));

        Livewire::test(ConnectionSettings::class)
            ->call('prepareSync')
            ->assertSet('syncPreview', null)
            ->assertSee('Não foi possível comunicar com o servidor central: connection refused');
    }

    public function test_operador_nao_sincroniza(): void
    {
        $this->bindFake();
        Livewire::actingAs(User::factory()->create(['role' => 'operator']));

        Livewire::test(ConnectionSettings::class)->assertForbidden();
    }
}
