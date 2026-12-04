<?php

namespace Tests\Feature;

use App\Livewire\GateSchedules as GateSchedulesComponent;
use App\Models\GateSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GateSchedulesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['central.portaria_id' => 1]);
    }

    public function test_operador_nao_acessa(): void
    {
        $op = User::factory()->create(['role' => 'operator']);
        $this->actingAs($op)->get('/agendamentos')->assertForbidden();
    }

    public function test_admin_acessa(): void
    {
        $this->actingAs($this->admin())->get('/agendamentos')->assertOk();
    }

    public function test_admin_cria_agendamento(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->set('name', 'Entrada')
            ->set('start_time', '07:00')
            ->set('end_time', '08:00')
            ->set('weekdays', [1, 2, 3, 4, 5])
            ->set('active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Agendamento salvo.');

        $this->assertDatabaseHas('gate_schedules', [
            'portaria_external_id' => 1, 'name' => 'Entrada', 'active' => true,
        ]);
        $this->assertSame([1, 2, 3, 4, 5], GateSchedule::first()->weekdays);
    }

    public function test_weekdays_persistem_como_inteiros(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->set('name', 'Entrada')
            ->set('start_time', '07:00')
            ->set('end_time', '08:00')
            ->set('weekdays', ['1', '2', '3']) // strings, como os checkboxes enviam
            ->set('active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([1, 2, 3], GateSchedule::first()->weekdays);
    }

    public function test_fim_deve_ser_depois_do_inicio(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->set('name', 'X')->set('start_time', '08:00')->set('end_time', '07:00')
            ->set('weekdays', [1])
            ->call('save')->assertHasErrors('end_time');
    }

    public function test_weekdays_obrigatorio(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->set('name', 'X')->set('start_time', '07:00')->set('end_time', '08:00')
            ->set('weekdays', [])
            ->call('save')->assertHasErrors('weekdays');
    }

    public function test_admin_edita(): void
    {
        $s = GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'Entrada', 'start_time' => '07:00',
            'end_time' => '08:00', 'weekdays' => [1], 'active' => true,
        ]);
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->call('edit', $s->id)
            ->set('name', 'Entrada manhã')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('Entrada manhã', $s->fresh()->name);
    }

    public function test_admin_exclui(): void
    {
        $s = GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'X', 'start_time' => '07:00',
            'end_time' => '08:00', 'weekdays' => [1], 'active' => true,
        ]);
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)->call('delete', $s->id);

        $this->assertDatabaseMissing('gate_schedules', ['id' => $s->id]);
    }

    public function test_admin_ativa_desativa(): void
    {
        $s = GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'X', 'start_time' => '07:00',
            'end_time' => '08:00', 'weekdays' => [1], 'active' => true,
        ]);
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)->call('toggle', $s->id);

        $this->assertFalse($s->fresh()->active);
    }

    public function test_formulario_abre_so_ao_adicionar_e_fecha_ao_salvar(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->assertDontSee('Novo agendamento')
            ->call('create')
            ->assertSet('showForm', true)
            ->assertSee('Novo agendamento')
            ->set('name', 'Entrada')->set('start_time', '07:00')->set('end_time', '08:00')
            ->set('weekdays', [1])
            ->call('save')
            ->assertSet('showForm', false)
            ->assertDontSee('Novo agendamento');
    }

    public function test_formulario_continua_aberto_com_erro_de_validacao(): void
    {
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->call('create')
            ->call('save')
            ->assertHasErrors(['name', 'start_time', 'end_time', 'weekdays'])
            ->assertSet('showForm', true);
    }

    public function test_editar_abre_preenchido_e_cancelar_descarta(): void
    {
        $s = GateSchedule::create([
            'portaria_external_id' => 1, 'name' => 'Entrada', 'start_time' => '07:00',
            'end_time' => '08:00', 'weekdays' => [1, 3], 'active' => true,
        ]);
        Livewire::actingAs($this->admin());

        Livewire::test(GateSchedulesComponent::class)
            ->call('edit', $s->id)
            ->assertSet('showForm', true)
            ->assertSee('Editar agendamento')
            ->assertSet('start_time', '07:00')
            ->set('name', 'Descartado')
            ->call('resetForm')
            ->assertSet('showForm', false)
            ->assertSet('editingId', null);

        $this->assertSame('Entrada', $s->fresh()->name);
    }
}
