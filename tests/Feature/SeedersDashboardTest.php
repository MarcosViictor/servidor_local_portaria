<?php

namespace Tests\Feature;

use App\Models\AccessRecord;
use App\Models\User;
use Database\Seeders\AccessRecordDemoSeeder;
use Database\Seeders\OperatorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedersDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_seeder_creates_a_login_able_operator(): void
    {
        $this->seed(OperatorUserSeeder::class);

        $user = User::where('email', 'operador@portaria.local')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('portaria', $user->password));
    }

    public function test_demo_seeder_creates_access_records(): void
    {
        $this->seed(AccessRecordDemoSeeder::class);

        $this->assertGreaterThanOrEqual(3, AccessRecord::count());
        $this->assertTrue(AccessRecord::where('type', 'manual')->exists());
        $this->assertTrue(AccessRecord::where('type', 'tag')->exists());
    }
}
