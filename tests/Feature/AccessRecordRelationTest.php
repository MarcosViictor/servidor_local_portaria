<?php

namespace Tests\Feature;

use App\Enums\AccessDecision;
use App\Enums\AccessType;
use App\Models\AccessRecord;
use App\Models\Portaria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessRecordRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_record_resolves_its_portaria_by_external_id(): void
    {
        Portaria::upsert(
            [['external_id' => 7, 'name' => 'Portaria Sul', 'description' => null, 'active' => true, 'synced_at' => now()]],
            ['external_id'],
            ['name', 'description', 'active', 'synced_at']
        );

        $record = AccessRecord::create([
            'tag_code' => 'XYZ',
            'portaria_external_id' => 7,
            'decision' => 'allowed',
            'type' => 'tag',
            'decided_at' => now(),
        ]);

        $this->assertSame('Portaria Sul', $record->portaria->name);
    }

    public function test_enum_labels(): void
    {
        $this->assertSame('Liberado', AccessDecision::Allowed->label());
        $this->assertSame('Negado', AccessDecision::Denied->label());
        $this->assertSame('Tag', AccessType::Tag->label());
        $this->assertSame('Manual', AccessType::Manual->label());
    }
}
