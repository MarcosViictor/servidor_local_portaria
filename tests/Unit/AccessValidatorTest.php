<?php

namespace Tests\Unit;

use App\Enums\AccessDecision;
use App\Services\Access\AccessValidatorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessValidatorTest extends TestCase
{
    use RefreshDatabase;

    private AccessValidatorService $validator;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2000-01-01 10:00:00');
        $this->validator = new AccessValidatorService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tag_desconhecida_retorna_tag_unknown(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_INEXISTENTE', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_unknown', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_tag_inativa_retorna_tag_unknown(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_unknown', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_portaria_nao_permitida_retorna_gate_not_allowed(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // Sem GroupGateLink vinculando grupo 3 à portaria 1

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_not_allowed', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_portaria_inativa_nega_com_gate_inactive(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_inactive', $result->denyReason);
    }

    public function test_portaria_removida_nega_com_gate_not_allowed(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'removed' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_not_allowed', $result->denyReason);
    }

    public function test_grupo_inativo_nega_acesso(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('access_groups')->insert([
            'external_id' => 3, 'name' => 'G3', 'active' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_not_allowed', $result->denyReason);
    }

    public function test_grupo_removido_nega_acesso(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('access_groups')->insert([
            'external_id' => 3, 'name' => 'G3', 'active' => true, 'removed' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_not_allowed', $result->denyReason);
    }

    public function test_group_gate_link_removido_nega_acesso(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'removed' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('gate_not_allowed', $result->denyReason);
    }

    public function test_horario_novo_vigente_nega_e_antigo_removido_nao_libera(): void
    {
        // Agora = sábado 10:00. Janela antiga (removida) 09:00-11:00 cabe agora;
        // janela nova (vigente) 12:00-13:00 não cabe. Deve negar (out_of_schedule).
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            ['external_id' => 15, 'group_external_id' => 3, 'weekday' => '6',
                'start_time' => '09:00', 'end_time' => '11:00', 'removed' => true,
                'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 16, 'group_external_id' => 3, 'weekday' => '6',
                'start_time' => '12:00', 'end_time' => '13:00', 'removed' => false,
                'created_at' => now(), 'updated_at' => now()],
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('out_of_schedule', $result->denyReason);
    }

    public function test_vinculo_veiculo_removido_nao_libera(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true, 'removed' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_unknown', $result->denyReason); // vínculo removido = tag sem vínculo vigente
    }

    public function test_fora_do_horario_retorna_out_of_schedule(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => (string) now()->dayOfWeek,
            'start_time' => '10:01',
            'end_time' => '10:02',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('out_of_schedule', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_dentro_do_horario_retorna_allowed(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => (string) now()->dayOfWeek,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertNull($result->denyReason);
        $this->assertSame(42, $result->tagGroupLinkExternalId);
    }

    public function test_sem_horario_definido_retorna_allowed_24h(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // Sem GroupSchedule para este grupo/dia

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertNull($result->denyReason);
        $this->assertSame(42, $result->tagGroupLinkExternalId);
    }

    // I-3: Janela noturna do MESMO dia (22:00–23:59). O servidor central garante start < end
    // na mesma data (AccessGroupSchedule::rules + validateSchedules), então uma
    // faixa noturna nunca cruza a meia-noite numa única linha.
    public function test_janela_noturna_do_mesmo_dia_libera_acesso(): void
    {
        // 2000-01-08 = sábado às 23:30
        Carbon::setTestNow('2000-01-08 23:30:00');

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 1, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 10,
            'tag_code' => 'TAG_NOTURNA', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'weekday' => '6', // sábado
            'start_time' => '22:00', 'end_time' => '23:59',
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_NOTURNA', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
    }

    // Uma faixa 22:00–23:59 (end > start) NÃO cruza a meia-noite, então não libera a
    // madrugada de domingo. Para liberar a madrugada, cadastra-se 22:00–02:00 (wrap,
    // end < start) — ver test_faixa_de_sabado_que_cruza_a_meia_noite_libera_madrugada_de_domingo.
    public function test_janela_de_sabado_nao_libera_madrugada_de_domingo(): void
    {
        // 2000-01-09 = domingo às 01:00 (dayOfWeek 0)
        Carbon::setTestNow('2000-01-09 01:00:00');

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 1, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 10,
            'tag_code' => 'TAG_NOTURNA', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'weekday' => '6', // sábado
            'start_time' => '22:00', 'end_time' => '23:59',
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_NOTURNA', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('out_of_schedule', $result->denyReason);
    }

    public function test_faixa_de_sabado_que_cruza_a_meia_noite_libera_madrugada_de_domingo(): void
    {
        // 2000-01-09 = domingo às 01:00 (dayOfWeek 0)
        Carbon::setTestNow('2000-01-09 01:00:00');

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 1, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 10,
            'tag_code' => 'TAG_WRAP', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'weekday' => '6', // sábado
            'start_time' => '22:00', 'end_time' => '02:00', // wrap
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_WRAP', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
    }

    public function test_faixa_wrap_libera_antes_da_meia_noite_no_proprio_dia(): void
    {
        // 2000-01-08 = sábado às 23:00 (parte antes da meia-noite)
        Carbon::setTestNow('2000-01-08 23:00:00');

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 1, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 10,
            'tag_code' => 'TAG_WRAP', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'weekday' => '6',
            'start_time' => '22:00', 'end_time' => '02:00',
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_WRAP', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
    }

    public function test_faixa_wrap_nega_apos_o_fim_da_cauda(): void
    {
        // 2000-01-09 = domingo às 03:00 (fora da cauda, que termina 02:00)
        Carbon::setTestNow('2000-01-09 03:00:00');

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 1, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 10,
            'tag_code' => 'TAG_WRAP', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 1, 'group_external_id' => 10, 'weekday' => '6',
            'start_time' => '22:00', 'end_time' => '02:00',
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG_WRAP', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('out_of_schedule', $result->denyReason);
    }

    public function test_horario_do_servidor_central_e_avaliado_em_hora_local(): void
    {
        // Instante 2026-07-01 17:50 UTC = 14:50 America/Sao_Paulo (quarta, dayOfWeek 3).
        // A janela do servidor central 14:00-15:00 é hora local: em UTC (17:50) estaria fora, mas a
        // decisão precisa usar a hora local — senão nega mesmo dentro do horário.
        Carbon::setTestNow(Carbon::parse('2026-07-01 17:50:00', 'UTC'));

        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            'external_id' => 15, 'group_external_id' => 3,
            'weekday' => '3', // quarta
            'start_time' => '14:00', 'end_time' => '15:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
    }

    // I-5: Tag em múltiplos grupos — o segundo grupo tem acesso
    public function test_tag_em_multiplos_grupos_usa_grupo_com_acesso(): void
    {
        // Grupo 20: sem GroupGateLink para portaria 1
        // Grupo 21: com GroupGateLink para portaria 1 → deve liberar
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            ['external_id' => 10, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 20, 'tag_code' => 'TAG_MULTI',
                'active' => true, 'synced_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 11, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 21, 'tag_code' => 'TAG_MULTI',
                'active' => true, 'synced_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 5, 'group_external_id' => 21, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        // Sem GroupSchedule para grupo 21 → liberado 24/7

        $result = $this->validator->validate('TAG_MULTI', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertSame(11, $result->tagGroupLinkExternalId);
    }

    // I-6: Múltiplas janelas de horário no mesmo dia
    public function test_segunda_janela_de_horario_libera_acesso(): void
    {
        // setUp congela em 10:00 (sábado) — fora da janela 06:00-09:00, dentro de 09:30-11:00
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 20, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 30,
            'tag_code' => 'TAG_JANELA', 'active' => true,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 8, 'group_external_id' => 30, 'gate_external_id' => 1,
            'synced_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_schedules')->insert([
            ['external_id' => 30, 'group_external_id' => 30, 'weekday' => '6', // sábado
                'start_time' => '06:00', 'end_time' => '09:00',
                'synced_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 31, 'group_external_id' => 30, 'weekday' => '6', // sábado
                'start_time' => '09:30', 'end_time' => '11:00',
                'synced_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $result = $this->validator->validate('TAG_JANELA', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
    }

    public function test_tag_de_funcionario_libera_quando_grupo_libera_portaria(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 90, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 3,
            'tag_code' => 'STAFF01', 'active' => true, 'removed' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 5, 'group_external_id' => 3, 'gate_external_id' => 1, 'removed' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $result = $this->validator->validate('STAFF01', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertSame(90, $result->tagGroupLinkExternalId);
    }

    /** Portaria 1 ativa + grupo 3 liberado nela, sem horários (24/7). */
    private function portariaComGrupoLiberado(): void
    {
        DB::table('portarias')->insert([
            'external_id' => 1, 'name' => 'P1', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('group_gate_links')->insert([
            'external_id' => 7, 'group_external_id' => 3, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function vinculo(int $externalId, int $groupExternalId, ?string $expiresOn, ?string $startsOn = null): void
    {
        DB::table('tag_group_links')->insert([
            'external_id' => $externalId, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => $groupExternalId,
            'tag_code' => 'TAG001', 'active' => true, 'starts_on' => $startsOn, 'expires_on' => $expiresOn,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_tag_vencida_ontem_nega_com_tag_expired(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '1999-12-31');

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_expired', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_tag_que_vence_hoje_libera_ate_o_fim_do_dia(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '2000-01-01');

        Carbon::setTestNow('2000-01-01 23:59:59');
        $this->assertSame(AccessDecision::Allowed, $this->validator->validate('TAG001', 1)->decision);

        Carbon::setTestNow('2000-01-02 00:00:00');
        $result = $this->validator->validate('TAG001', 1);
        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_expired', $result->denyReason);
    }

    public function test_tag_sem_validade_continua_liberando(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, null);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertSame(42, $result->tagGroupLinkExternalId);
    }

    public function test_vinculo_vencido_nao_impede_vinculo_valido_da_mesma_tag(): void
    {
        $this->portariaComGrupoLiberado();
        DB::table('group_gate_links')->insert([
            'external_id' => 8, 'group_external_id' => 4, 'gate_external_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->vinculo(42, 3, '1999-12-31');
        $this->vinculo(43, 4, null);

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Allowed, $result->decision);
        $this->assertSame(43, $result->tagGroupLinkExternalId);
    }

    public function test_vinculo_inativo_e_vencido_continua_tag_unknown(): void
    {
        $this->portariaComGrupoLiberado();
        DB::table('tag_group_links')->insert([
            'external_id' => 42, 'binding_type' => 'vehicle', 'vehicle_external_id' => 1, 'group_external_id' => 3,
            'tag_code' => 'TAG001', 'active' => false, 'expires_on' => '1999-12-31',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertSame('tag_unknown', $this->validator->validate('TAG001', 1)->denyReason);
    }

    public function test_visitante_vencido_nega_com_tag_expired_e_valido_libera(): void
    {
        $this->portariaComGrupoLiberado();
        DB::table('tag_group_links')->insert([
            'external_id' => 50, 'binding_type' => 'visitor', 'group_external_id' => 3, 'tag_code' => 'VIS-01',
            'visitor_name' => 'João Visitante', 'active' => true, 'expires_on' => '1999-12-31',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('tag_group_links')->insert([
            'external_id' => 51, 'binding_type' => 'visitor', 'group_external_id' => 3, 'tag_code' => 'VIS-02',
            'visitor_name' => 'Ana Visitante', 'active' => true, 'expires_on' => '2000-01-01',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertSame('tag_expired', $this->validator->validate('VIS-01', 1)->denyReason);
        $this->assertSame(AccessDecision::Allowed, $this->validator->validate('VIS-02', 1)->decision);
    }

    public function test_acesso_que_comeca_amanha_nega_com_tag_not_started(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '2000-01-05', '2000-01-02');

        $result = $this->validator->validate('TAG001', 1);

        $this->assertSame(AccessDecision::Denied, $result->decision);
        $this->assertSame('tag_not_started', $result->denyReason);
        $this->assertNull($result->tagGroupLinkExternalId);
    }

    public function test_acesso_passa_a_valer_na_virada_da_meia_noite_do_dia_do_inicio(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '2000-01-05', '2000-01-02');

        Carbon::setTestNow('2000-01-01 23:59:59');
        $this->assertSame('tag_not_started', $this->validator->validate('TAG001', 1)->denyReason);

        Carbon::setTestNow('2000-01-02 00:00:00');
        $this->assertSame(AccessDecision::Allowed, $this->validator->validate('TAG001', 1)->decision);
    }

    public function test_acesso_de_um_dia_so_vale_do_inicio_ao_fim_do_mesmo_dia(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '2000-01-02', '2000-01-02');

        Carbon::setTestNow('2000-01-02 00:00:00');
        $this->assertSame(AccessDecision::Allowed, $this->validator->validate('TAG001', 1)->decision);

        Carbon::setTestNow('2000-01-03 00:00:00');
        $this->assertSame('tag_expired', $this->validator->validate('TAG001', 1)->denyReason);
    }

    public function test_acesso_que_comecou_hoje_libera(): void
    {
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '2000-01-05', '2000-01-01');

        $this->assertSame(AccessDecision::Allowed, $this->validator->validate('TAG001', 1)->decision);
    }

    public function test_vinculo_vencido_e_outro_futuro_nega_com_tag_not_started(): void
    {
        // Há um acesso marcado: "ainda não começou" explica melhor que "expirada".
        $this->portariaComGrupoLiberado();
        $this->vinculo(42, 3, '1999-12-31', '1999-12-30');
        $this->vinculo(43, 3, '2000-01-05', '2000-01-03');

        $this->assertSame('tag_not_started', $this->validator->validate('TAG001', 1)->denyReason);
    }
}
