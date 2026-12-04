<?php

namespace Tests\Feature;

use App\Livewire\UserManagement;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_non_admin_cannot_access_users_page(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get('/usuarios')->assertForbidden();
    }

    public function test_admin_can_access_users_page(): void
    {
        $this->actingAs($this->admin())->get('/usuarios')->assertOk();
    }

    public function test_admin_creates_operator(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)
            ->set('name', 'João Porteiro')
            ->set('email', 'joao@portaria.local')
            ->set('password', 'senha1234')
            ->set('password_confirmation', 'senha1234')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'joao@portaria.local',
            'role' => 'operator',
            'active' => true,
        ]);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'dup@portaria.local']);
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)
            ->set('name', 'X')
            ->set('email', 'dup@portaria.local')
            ->set('password', 'senha1234')
            ->set('password_confirmation', 'senha1234')
            ->call('save')
            ->assertHasErrors(['email']);
    }

    public function test_password_must_be_confirmed_and_min_8(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)
            ->set('name', 'X')
            ->set('email', 'x@portaria.local')
            ->set('password', 'short')
            ->set('password_confirmation', 'nope')
            ->call('save')
            ->assertHasErrors(['password']);
    }

    public function test_admin_edits_operator_keeping_password_when_blank(): void
    {
        $op = User::factory()->create([
            'role' => 'operator',
            'name' => 'Old',
            'password' => Hash::make('original1'),
        ]);
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)
            ->call('edit', $op->id)
            ->set('name', 'New Name')
            ->call('save')
            ->assertHasNoErrors();

        $op->refresh();
        $this->assertSame('New Name', $op->name);
        $this->assertTrue(Hash::check('original1', $op->password));
    }

    public function test_toggle_changes_active(): void
    {
        $op = User::factory()->create(['role' => 'operator', 'active' => true]);
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)->call('toggle', $op->id);

        $this->assertFalse($op->refresh()->active);
    }

    public function test_delete_soft_deletes_operator(): void
    {
        $op = User::factory()->create(['role' => 'operator']);
        $this->actingAs($this->admin());

        Livewire::test(UserManagement::class)->call('delete', $op->id);

        $this->assertSoftDeleted('users', ['id' => $op->id]);
    }

    public function test_inactive_operator_cannot_login(): void
    {
        $op = User::factory()->create([
            'role' => 'operator',
            'active' => false,
            'password' => Hash::make('senha1234'),
        ]);

        $this->post('/login', ['email' => $op->email, 'password' => 'senha1234'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_soft_deleted_user_cannot_login(): void
    {
        $op = User::factory()->create([
            'role' => 'operator',
            'password' => Hash::make('senha1234'),
        ]);
        $op->delete();

        $this->post('/login', ['email' => $op->email, 'password' => 'senha1234'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_seeder_creates_admin_and_is_idempotent(): void
    {
        (new AdminUserSeeder)->run();
        (new AdminUserSeeder)->run();

        $this->assertSame(1, User::where('email', 'admin@portaria.local')->count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin@portaria.local',
            'role' => 'admin',
        ]);
    }
}
