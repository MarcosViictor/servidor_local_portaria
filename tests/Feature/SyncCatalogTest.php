<?php

namespace Tests\Feature;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use App\Catalog\SyncCatalogService;
use App\Enums\SyncStatus;
use App\Models\GateEvent;
use App\Models\GroupSchedule;
use App\Models\Portaria;
use App\Models\Staff;
use App\Models\SyncRun;
use App\Models\TagGroupLink;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class SyncCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function snapshot(string $generatedAt, string $gateName = 'Portaria Principal'): CatalogSnapshot
    {
        return new CatalogSnapshot(
            generatedAt: Carbon::parse($generatedAt),
            gates: [['external_id' => 1, 'name' => $gateName, 'description' => null, 'active' => true]],
            groups: [['external_id' => 3, 'name' => 'Funcionários', 'description' => null, 'active' => true]],
            vehicles: [['external_id' => 12, 'name' => 'Empilhadeira 03', 'license_plate' => 'EMP-0003', 'model' => 'Toyota']],
            staff: [],
            groupGateLinks: [['external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1]],
            tagGroupLinks: [['external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 12, 'group_external_id' => 3, 'tag_code' => 'ABCD1234', 'active' => true]],
            schedules: [['external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '18:00']],
        );
    }

    private function bindFake(CatalogSnapshot $snapshot): FakeCatalogClient
    {
        $fake = new FakeCatalogClient($snapshot);
        $this->app->instance(CatalogClient::class, $fake);

        return $fake;
    }

    private function eventSnapshot(string $generatedAt, array $event): CatalogSnapshot
    {
        return new CatalogSnapshot(
            generatedAt: Carbon::parse($generatedAt),
            gates: [], groups: [], vehicles: [], staff: [], groupGateLinks: [], tagGroupLinks: [], schedules: [],
            events: [$event + ['external_id' => 70, 'name' => 'Formatura', 'date' => '2026-10-18',
                'start_time' => '18:30', 'end_time' => '23:00']],
        );
    }

    public function test_sync_grava_os_eventos_da_portaria(): void
    {
        $this->bindFake($this->eventSnapshot('2026-10-14T10:00:00Z', []));

        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('gate_events', ['external_id' => 70, 'name' => 'Formatura', 'removed' => false]);
        $this->assertSame('2026-10-18', GateEvent::first()->date->toDateString());
    }

    public function test_delta_atualiza_o_horario_sem_apagar_o_controle_local(): void
    {
        $fake = $this->bindFake($this->eventSnapshot('2026-10-14T10:00:00Z', []));
        app(SyncCatalogService::class)->sync();
        GateEvent::query()->update(['applied_start_at' => '2026-10-18 18:30:00']);

        $fake->setSnapshot($this->eventSnapshot('2026-10-14T11:00:00Z', ['end_time' => '23:30', 'removed' => true]));
        app(SyncCatalogService::class)->sync();

        $e = GateEvent::first();
        $this->assertSame('23:30', substr((string) $e->end_time, 0, 5));
        $this->assertTrue($e->removed);
        $this->assertSame('2026-10-18 18:30:00', $e->applied_start_at->toDateTimeString());
    }

    public function test_full_marca_como_removido_o_evento_em_curso_ausente_em_vez_de_apagar(): void
    {
        $base = ['date' => '2026-10-18', 'start_time' => '18:30', 'end_time' => '23:00', 'synced_at' => now()];
        GateEvent::create($base + ['external_id' => 70, 'name' => 'Em curso', 'applied_start_at' => '2026-10-18 18:30:00']);
        GateEvent::create($base + ['external_id' => 71, 'name' => 'Acabou',
            'applied_start_at' => '2026-10-18 18:30:00', 'applied_end_at' => '2026-10-18 23:00:00']);
        GateEvent::create($base + ['external_id' => 72, 'name' => 'Nunca aplicado']);

        $this->bindFake(CatalogSnapshot::empty());
        $run = app(SyncCatalogService::class)->sync(full: true);

        // O em curso fica (marcado removido) para o EventAutomationService religar o relé.
        $this->assertDatabaseHas('gate_events', ['external_id' => 70, 'removed' => true]);
        $this->assertDatabaseMissing('gate_events', ['external_id' => 71]);
        $this->assertDatabaseMissing('gate_events', ['external_id' => 72]);
        $this->assertSame(2, $run->counts['pruned']['events']);
    }

    public function test_first_sync_populates_all_six_entity_types(): void
    {
        $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));

        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('portarias', ['external_id' => 1, 'name' => 'Portaria Principal']);
        $this->assertDatabaseHas('access_groups', ['external_id' => 3, 'name' => 'Funcionários']);
        $this->assertDatabaseHas('vehicles', ['external_id' => 12, 'license_plate' => 'EMP-0003']);
        $this->assertDatabaseHas('group_gate_links', ['external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1]);
        $this->assertDatabaseHas('tag_group_links', ['external_id' => 42, 'tag_code' => 'ABCD1234', 'active' => true]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15, 'weekday' => 'monday', 'start_time' => '08:00']);

        $run = SyncRun::latest('id')->first();
        $this->assertSame(SyncStatus::Success, $run->status);
        $this->assertSame(1, $run->counts['gates']);
        $this->assertSame(1, $run->counts['tag_group_links']);
    }

    public function test_resync_is_idempotent_and_updates_in_place(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z', 'Portaria Original'));
        app(SyncCatalogService::class)->sync();

        $fake->setSnapshot($this->snapshot('2026-06-30T11:00:00Z', 'Portaria Renomeada'));
        app(SyncCatalogService::class)->sync();

        $this->assertSame(1, Portaria::count());
        $this->assertDatabaseHas('portarias', ['external_id' => 1, 'name' => 'Portaria Renomeada']);
    }

    public function test_resync_conta_registros_do_payload_nao_affected_rows(): void
    {
        // 1º sync são inserts: counts reflete o payload.
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z', 'Portaria Original'));
        app(SyncCatalogService::class)->sync();

        // 2º sync reprocessa os mesmos external_id (UPDATE). No MySQL, ON DUPLICATE KEY UPDATE
        // reporta 2 affected rows por linha atualizada; counts NÃO pode refletir isso —
        // deve ser o número de registros sincronizados (1 de cada), independente do banco.
        $fake->setSnapshot($this->snapshot('2026-06-30T11:00:00Z', 'Portaria Renomeada'));
        $run = app(SyncCatalogService::class)->sync();

        $this->assertSame(1, $run->counts['gates']);
        $this->assertSame(1, $run->counts['groups']);
        $this->assertSame(1, $run->counts['vehicles']);
        $this->assertSame(1, $run->counts['group_gate_links']);
        $this->assertSame(1, $run->counts['tag_group_links']);
        $this->assertSame(1, $run->counts['schedules']);
    }

    public function test_second_sync_passes_generated_at_of_first_as_since(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        $fake->setSnapshot($this->snapshot('2026-06-30T11:00:00Z'));
        app(SyncCatalogService::class)->sync();

        $this->assertNotNull($fake->lastSince);
        $this->assertTrue(Carbon::parse('2026-06-30T10:00:00Z')->equalTo($fake->lastSince));
    }

    public function test_tag_group_link_with_active_false_is_upserted_not_deleted(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        $inactiveSnapshot = new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [],
            groups: [],
            vehicles: [],
            staff: [],
            groupGateLinks: [],
            tagGroupLinks: [['external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 12, 'group_external_id' => 3, 'tag_code' => 'ABCD1234', 'active' => false]],
            schedules: [],
        );
        $fake->setSnapshot($inactiveSnapshot);
        app(SyncCatalogService::class)->sync();

        $this->assertSame(1, TagGroupLink::count());
        $this->assertDatabaseHas('tag_group_links', ['external_id' => 42, 'active' => false]);
    }

    public function test_failure_records_error_run_and_rolls_back(): void
    {
        Log::spy();
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        $fake->failWith(new RuntimeException('boom'));

        try {
            app(SyncCatalogService::class)->sync();
            $this->fail('esperava exceção');
        } catch (RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }

        $this->assertSame(0, Portaria::count());
        $run = SyncRun::latest('id')->first();
        $this->assertSame(SyncStatus::Error, $run->status);
        $this->assertStringContainsString('boom', $run->error_message);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_delta_preserva_group_gate_link_inalterado(): void
    {
        // 1º sync (full): popula o vínculo 7.
        $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();
        $this->assertDatabaseHas('group_gate_links', ['external_id' => 7]);

        // 2º sync é delta (since setado): o servidor central envia só o vínculo alterado (99).
        // O vínculo 7, inalterado, não vem no payload — e NÃO deve ser apagado.
        $fake = new FakeCatalogClient(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [['external_id' => 99, 'group_external_id' => 3, 'gate_external_id' => 1]],
            tagGroupLinks: [],
            schedules: [],
        ));
        $this->app->instance(CatalogClient::class, $fake);
        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('group_gate_links', ['external_id' => 7]);
        $this->assertDatabaseHas('group_gate_links', ['external_id' => 99]);
    }

    public function test_delta_preserva_group_schedule_inalterado(): void
    {
        // 1º sync (full): popula o horário 15.
        $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);

        // 2º sync é delta: só o horário alterado (88) vem; o 15 não deve ser apagado.
        $fake = new FakeCatalogClient(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [['external_id' => 88, 'group_external_id' => 3, 'weekday' => 'tuesday', 'start_time' => '09:00', 'end_time' => '17:00']],
        ));
        $this->app->instance(CatalogClient::class, $fake);
        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 88]);
    }

    public function test_carga_completa_nao_apaga_linhas_ausentes_do_payload(): void
    {
        // Registros pré-existentes no espelho que não vêm no payload.
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday',
            'start_time' => '08:00', 'end_time' => '18:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // 1º sync full: payload traz outros ids (99/88). Sem prune, 7/15 permanecem.
        $this->bindFake(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T10:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [['external_id' => 99, 'group_external_id' => 3, 'gate_external_id' => 1]],
            tagGroupLinks: [],
            schedules: [['external_id' => 88, 'group_external_id' => 3, 'weekday' => 'tuesday', 'start_time' => '09:00', 'end_time' => '17:00']],
        ));
        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('group_gate_links', ['external_id' => 7]);
        $this->assertDatabaseHas('group_gate_links', ['external_id' => 99]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 88]);
    }

    public function test_full_ignora_o_marcador_incremental(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        app(SyncCatalogService::class)->sync(full: true);

        $this->assertNull($fake->lastSince);
        $this->assertNull(SyncRun::latest('id')->first()->updated_since);
    }

    public function test_full_remove_do_espelho_o_que_nao_veio_do_servidor_central(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        // Servidor central deixou de mandar o horário 15 e o vínculo 42; mandou o horário 88 no lugar.
        $fake->setSnapshot(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [['external_id' => 1, 'name' => 'Portaria Principal', 'description' => null, 'active' => true]],
            groups: [['external_id' => 3, 'name' => 'Funcionários', 'description' => null, 'active' => true]],
            vehicles: [['external_id' => 12, 'name' => 'Empilhadeira 03', 'license_plate' => 'EMP-0003', 'model' => 'Toyota']],
            staff: [],
            groupGateLinks: [['external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1]],
            tagGroupLinks: [],
            schedules: [['external_id' => 88, 'group_external_id' => 3, 'weekday' => 'tuesday', 'start_time' => '09:00', 'end_time' => '17:00']],
        ));
        $run = app(SyncCatalogService::class)->sync(full: true);

        $this->assertDatabaseMissing('group_schedules', ['external_id' => 15]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 88]);
        $this->assertDatabaseMissing('tag_group_links', ['external_id' => 42]);
        $this->assertDatabaseHas('access_groups', ['external_id' => 3]);
        $this->assertSame(['tag_group_links' => 1, 'schedules' => 1], $run->counts['pruned']);
    }

    public function test_full_nao_remove_quando_a_confirmacao_e_negada(): void
    {
        $fake = $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        $fake->setSnapshot(CatalogSnapshot::empty());
        $seen = null;
        $run = app(SyncCatalogService::class)->sync(full: true, confirmPrune: function (array $pending) use (&$seen) {
            $seen = $pending;

            return false;
        });

        $this->assertSame(1, $seen['tag_group_links']);
        $this->assertDatabaseHas('tag_group_links', ['external_id' => 42]);
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15]);
        $this->assertSame([], $run->counts['pruned']);
    }

    public function test_sync_persiste_removed_vindo_do_servidor_central(): void
    {
        $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        // 2º sync: o servidor central marca o horário 15 e o vínculo grupo-portão 7 como removidos.
        $fake = new FakeCatalogClient(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [['external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1, 'removed' => true]],
            tagGroupLinks: [],
            schedules: [['external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '18:00', 'removed' => true]],
        ));
        $this->app->instance(CatalogClient::class, $fake);
        app(SyncCatalogService::class)->sync();

        // Linha continua existindo fisicamente, agora marcada removed = true.
        $this->assertTrue((bool) DB::table('group_schedules')->where('external_id', 15)->value('removed'));
        $this->assertTrue((bool) DB::table('group_gate_links')->where('external_id', 7)->value('removed'));
    }

    public function test_sync_revive_registro_ao_reenviar_removed_false(): void
    {
        // 1º sync: popula o horário 15 normal
        $this->bindFake($this->snapshot('2026-06-30T10:00:00Z'));
        app(SyncCatalogService::class)->sync();

        // 2º sync: o servidor central marca o horário 15 como removido (removed = true)
        $fake = new FakeCatalogClient(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T11:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [['external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '18:00', 'removed' => true]],
        ));
        $this->app->instance(CatalogClient::class, $fake);
        app(SyncCatalogService::class)->sync();

        $this->assertTrue((bool) DB::table('group_schedules')->where('external_id', 15)->value('removed'));

        // 3º sync: o servidor central reenvia o horário 15 SEM removed (revival ⇒ default false)
        $fake->setSnapshot(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-06-30T12:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [],
            tagGroupLinks: [],
            schedules: [['external_id' => 15, 'group_external_id' => 3, 'weekday' => 'monday', 'start_time' => '08:00', 'end_time' => '18:00']],
        ));
        app(SyncCatalogService::class)->sync();

        // Revivido: removed = false e visível na consulta do model (sem global scope).
        $this->assertDatabaseHas('group_schedules', ['external_id' => 15, 'removed' => false]);
        $this->assertTrue(GroupSchedule::where('external_id', 15)->exists());
    }

    public function test_sync_upserts_staff_and_honors_removed(): void
    {
        $fake = $this->bindFake(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-07-06T10:00:00Z'),
            gates: [], groups: [], vehicles: [],
            staff: [['external_id' => 5858, 'name' => 'ADAUTO ROCHA DOMINGOS', 'removed' => false]],
            groupGateLinks: [], tagGroupLinks: [], schedules: [],
        ));
        app(SyncCatalogService::class)->sync();
        $this->assertDatabaseHas('staff', ['external_id' => 5858, 'name' => 'ADAUTO ROCHA DOMINGOS', 'removed' => false]);

        $fake->setSnapshot(new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-07-06T11:00:00Z'),
            gates: [], groups: [], vehicles: [],
            staff: [['external_id' => 5858, 'name' => 'ADAUTO ROCHA DOMINGOS', 'removed' => true]],
            groupGateLinks: [], tagGroupLinks: [], schedules: [],
        ));
        app(SyncCatalogService::class)->sync();
        $this->assertDatabaseHas('staff', ['external_id' => 5858, 'removed' => true]);
        $this->assertSame(1, Staff::count());
    }

    public function test_staff_link_ingests_binding_type_and_flattened_external_vehicle(): void
    {
        $snapshot = new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-07-06T10:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [],
            tagGroupLinks: [[
                'external_id' => 77, 'binding_type' => 'staff', 'vehicle_external_id' => null,
                'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => '123', 'active' => true,
                'vehicle_profile' => ['license_plate' => 'PMR5G98', 'model' => 'Fan', 'brand' => 'Honda', 'color' => 'Vermelha', 'notes' => 'teste'],
            ]],
            schedules: [],
        );
        $this->bindFake($snapshot);

        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('tag_group_links', [
            'external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858,
            'vehicle_external_id' => null, 'tag_code' => '123', 'license_plate' => 'PMR5G98', 'model' => 'Fan',
        ]);
    }

    public function test_link_without_binding_type_fails_loud_naming_the_external_id(): void
    {
        $snapshot = new CatalogSnapshot(
            generatedAt: Carbon::parse('2026-07-06T10:00:00Z'),
            gates: [], groups: [], vehicles: [], staff: [],
            groupGateLinks: [],
            // Vínculo de funcionário que chegou sem binding_type: não pode cair
            // silenciosamente em 'vehicle' — deve falhar alto citando o external_id.
            tagGroupLinks: [[
                'external_id' => 91, 'staff_external_id' => 5858, 'group_external_id' => 7,
                'tag_code' => '123', 'active' => true,
            ]],
            schedules: [],
        );
        $this->bindFake($snapshot);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('91');

        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseMissing('tag_group_links', ['external_id' => 91]);
    }

    private function linkSnapshot(string $generatedAt, array $link, array $gates = []): CatalogSnapshot
    {
        return new CatalogSnapshot(
            generatedAt: Carbon::parse($generatedAt),
            gates: $gates, groups: [], vehicles: [], staff: [], groupGateLinks: [],
            tagGroupLinks: [$link + [
                'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 12,
                'group_external_id' => 3, 'tag_code' => 'ABCD1234', 'active' => true,
            ]],
            schedules: [],
        );
    }

    public function test_sync_grava_expires_on_e_ausencia_grava_null(): void
    {
        $fake = $this->bindFake($this->linkSnapshot('2026-10-13T10:00:00Z', ['expires_on' => '2026-10-20']));
        app(SyncCatalogService::class)->sync();
        $this->assertSame('2026-10-20', TagGroupLink::where('external_id', 42)->first()->expires_on->toDateString());

        $fake->setSnapshot($this->linkSnapshot('2026-10-13T11:00:00Z', []));
        app(SyncCatalogService::class)->sync();
        $this->assertNull(TagGroupLink::where('external_id', 42)->first()->expires_on);
    }

    public function test_delta_com_nova_validade_sobrescreve_e_null_zera(): void
    {
        $fake = $this->bindFake($this->linkSnapshot('2026-10-13T10:00:00Z', ['expires_on' => '2026-10-10']));
        app(SyncCatalogService::class)->sync();

        $fake->setSnapshot($this->linkSnapshot('2026-10-13T11:00:00Z', ['expires_on' => '2026-11-10']));
        app(SyncCatalogService::class)->sync();
        $this->assertSame('2026-11-10', TagGroupLink::where('external_id', 42)->first()->expires_on->toDateString());

        $fake->setSnapshot($this->linkSnapshot('2026-10-13T12:00:00Z', ['expires_on' => null]));
        app(SyncCatalogService::class)->sync();
        $this->assertNull(TagGroupLink::where('external_id', 42)->first()->expires_on);
    }

    public function test_campo_desconhecido_no_payload_nao_derruba_o_sync(): void
    {
        $this->bindFake($this->linkSnapshot(
            '2026-10-13T10:00:00Z',
            ['expires_on' => '2026-10-20', 'category' => 'temporaria'],
            [['external_id' => 1, 'name' => 'Portaria Principal', 'description' => null, 'active' => true, 'campo_novo' => 'x']],
        ));

        $run = app(SyncCatalogService::class)->sync();

        $this->assertSame(SyncStatus::Success, $run->status);
        $this->assertDatabaseHas('portarias', ['external_id' => 1, 'name' => 'Portaria Principal']);
        $this->assertDatabaseHas('tag_group_links', ['external_id' => 42, 'tag_code' => 'ABCD1234']);
    }

    public function test_expires_on_em_formato_iso_e_gravado_como_data(): void
    {
        // Cast `date` padrão do Laravel serializa como ISO 8601; a coluna DATE do MySQL
        // estrito recusaria e derrubaria o sync inteiro.
        $this->bindFake($this->linkSnapshot('2026-10-13T10:00:00Z', ['expires_on' => '2026-10-20T00:00:00.000000Z']));

        app(SyncCatalogService::class)->sync();

        $this->assertSame('2026-10-20', DB::table('tag_group_links')->where('external_id', 42)->value('expires_on'));
    }

    public function test_sync_grava_vinculo_de_visitante_com_nome_veiculo_e_validade(): void
    {
        // Visitante sem cadastro, nome digitado, veículo opcional.
        $this->bindFake($this->linkSnapshot('2026-10-13T10:00:00Z', [
            'external_id' => 50, 'binding_type' => 'visitor', 'vehicle_external_id' => null, 'staff_external_id' => null,
            'tag_code' => 'VIS-01', 'visitor_name' => 'João Visitante', 'expires_on' => '2026-10-14',
            'vehicle_profile' => ['model' => 'Gol', 'license_plate' => 'ABC1D23'],
        ]));

        app(SyncCatalogService::class)->sync();

        $this->assertDatabaseHas('tag_group_links', [
            'external_id' => 50, 'binding_type' => 'visitor', 'visitor_name' => 'João Visitante',
            'vehicle_external_id' => null, 'staff_external_id' => null, 'model' => 'Gol', 'license_plate' => 'ABC1D23',
        ]);
        $this->assertSame('2026-10-14', TagGroupLink::where('external_id', 50)->first()->expires_on->toDateString());
    }

    public function test_sync_grava_starts_on_so_como_data_e_ausencia_grava_null(): void
    {
        $fake = $this->bindFake($this->linkSnapshot('2026-10-14T10:00:00Z', [
            'starts_on' => '2026-10-16T00:00:00.000000Z', 'expires_on' => '2026-10-18',
        ]));
        app(SyncCatalogService::class)->sync();
        $this->assertSame('2026-10-16', DB::table('tag_group_links')->where('external_id', 42)->value('starts_on'));
        $this->assertSame('2026-10-16', TagGroupLink::where('external_id', 42)->first()->starts_on->toDateString());

        $fake->setSnapshot($this->linkSnapshot('2026-10-14T11:00:00Z', []));
        app(SyncCatalogService::class)->sync();
        $this->assertNull(TagGroupLink::where('external_id', 42)->first()->starts_on);
    }
}
