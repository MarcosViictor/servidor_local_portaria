<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ManageSettingsGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pode_gerenciar_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->assertTrue(Gate::forUser($admin)->allows('manage-settings'));
    }

    public function test_operador_nao_pode(): void
    {
        $op = User::factory()->create(['role' => 'operator']);
        $this->assertFalse(Gate::forUser($op)->allows('manage-settings'));
    }
}
