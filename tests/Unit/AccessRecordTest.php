<?php

namespace Tests\Unit;

use App\DTO\AccessResult;
use App\Enums\AccessDecision;
use App\Models\AccessRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_loga_acesso_liberado(): void
    {
        $result = new AccessResult(AccessDecision::Allowed, null, 42);

        AccessRecord::logDecision('TAG001', 1, $result);

        $this->assertDatabaseHas('access_records', [
            'tag_code' => 'TAG001',
            'portaria_external_id' => 1,
            'tag_group_link_external_id' => 42,
            'decision' => 'allowed',
            'type' => 'tag',
            'deny_reason' => null,
        ]);
    }

    public function test_loga_acesso_negado_tag_unknown(): void
    {
        $result = new AccessResult(AccessDecision::Denied, 'tag_unknown', null);

        AccessRecord::logDecision('TAG_DESCONHECIDA', 2, $result);

        $this->assertDatabaseHas('access_records', [
            'tag_code' => 'TAG_DESCONHECIDA',
            'portaria_external_id' => 2,
            'tag_group_link_external_id' => null,
            'decision' => 'denied',
            'deny_reason' => 'tag_unknown',
        ]);
    }

    public function test_loga_acesso_negado_com_link_preenchido(): void
    {
        $result = new AccessResult(AccessDecision::Denied, 'out_of_schedule', 42);

        AccessRecord::logDecision('TAG001', 1, $result);

        $this->assertDatabaseHas('access_records', [
            'tag_group_link_external_id' => 42,
            'decision' => 'denied',
            'deny_reason' => 'out_of_schedule',
        ]);
    }

    public function test_deny_reason_label_traduz_cada_codigo_conhecido(): void
    {
        $esperado = [
            'tag_expired' => 'Tag expirada',
            'tag_unknown' => 'Tag não cadastrada',
            'out_of_schedule' => 'Fora do horário',
            'gate_not_allowed' => 'Portaria não liberada para a tag',
            'gate_inactive' => 'Portaria inativa',
            'falha_raspberry' => 'Falha ao acionar o portão',
            'tag_not_started' => 'Acesso ainda não começou',
        ];

        foreach ($esperado as $codigo => $texto) {
            $this->assertSame($texto, (new AccessRecord(['deny_reason' => $codigo]))->denyReasonLabel());
        }
    }

    public function test_deny_reason_label_sem_motivo_e_null_e_codigo_desconhecido_aparece_cru(): void
    {
        $this->assertNull((new AccessRecord)->denyReasonLabel());
        $this->assertSame('motivo_legado', (new AccessRecord(['deny_reason' => 'motivo_legado']))->denyReasonLabel());
    }
}
