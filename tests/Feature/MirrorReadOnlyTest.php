<?php

namespace Tests\Feature;

use App\Models\Portaria;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class MirrorReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_mirror_model_directly_is_blocked(): void
    {
        $this->expectException(RuntimeException::class);

        $portaria = new Portaria;
        $portaria->external_id = 1;
        $portaria->name = 'Principal';
        $portaria->save();
    }

    public function test_upsert_bypasses_the_read_only_guard(): void
    {
        Portaria::upsert(
            [['external_id' => 1, 'name' => 'Principal', 'description' => null, 'active' => true, 'synced_at' => now()]],
            ['external_id'],
            ['name', 'description', 'active', 'synced_at']
        );

        $this->assertDatabaseHas('portarias', ['external_id' => 1, 'name' => 'Principal']);
    }

    public function test_saving_staff_directly_is_blocked(): void
    {
        $this->expectException(RuntimeException::class);
        $staff = new Staff(['external_id' => 1, 'name' => 'X']);
        $staff->save();
    }
}
