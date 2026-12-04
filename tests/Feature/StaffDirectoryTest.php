<?php

namespace Tests\Feature;

use App\Livewire\StaffDirectory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class StaffDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function seedFuncionario(): void
    {
        DB::table('portarias')->insert(['external_id' => 1, 'name' => 'Creche', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'Grupo Teste', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('group_gate_links')->insert(['external_id' => 8, 'group_external_id' => 7, 'gate_external_id' => 1, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert(['external_id' => 5858, 'name' => 'ADAUTO ROCHA DOMINGOS', 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tag_group_links')->insert([
            'external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7,
            'tag_code' => '123', 'active' => true, 'removed' => false,
            'license_plate' => 'PMR5G98', 'model' => 'Fan',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function seedDois(): void
    {
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'Grupo Teste', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert([
            ['external_id' => 5858, 'name' => 'ADAUTO ROCHA', 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 6000, 'name' => 'MARIA SILVA', 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tag_group_links')->insert([
            ['external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => '123', 'active' => true, 'removed' => false, 'license_plate' => 'PMR5G98', 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 78, 'binding_type' => 'staff', 'staff_external_id' => 6000, 'group_external_id' => 7, 'tag_code' => '999', 'active' => false, 'removed' => false, 'license_plate' => 'XYZ9990', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_guest_e_redirecionado_para_login(): void
    {
        $this->get('/funcionarios')->assertRedirect('/login');
    }

    public function test_render_autenticado_lista_funcionario_com_dados(): void
    {
        $this->seedFuncionario();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/funcionarios');

        $response->assertOk();
        $response->assertSee('ADAUTO ROCHA DOMINGOS');
        $response->assertSee('123');            // tag
        $response->assertSee('Grupo Teste');    // grupo
        $response->assertSee('Creche');         // portaria liberada
        $response->assertSee('PMR5G98');        // veículo externo
    }

    public function test_funcionario_com_link_ativo_e_inativo_classifica_pelo_representativo(): void
    {
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'G', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert(['external_id' => 5858, 'name' => 'ADAUTO', 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tag_group_links')->insert([
            ['external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'ATIVA', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 78, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'VELHA', 'active' => false, 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->actingAs(User::factory()->create());

        Livewire::test(StaffDirectory::class)->assertSee('ADAUTO')->assertSee('ATIVA');
    }

    public function test_representativo_prefere_vinculo_nao_removido_sobre_ativo_removido(): void
    {
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'G', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert(['external_id' => 5858, 'name' => 'ADAUTO', 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tag_group_links')->insert([
            ['external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'ATIVAREM', 'active' => true, 'removed' => true, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 78, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'VIVA', 'active' => false, 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->actingAs(User::factory()->create());

        Livewire::test(StaffDirectory::class)->assertSee('ADAUTO')->assertSee('VIVA');
    }

    public function test_funcionario_removido_nao_aparece_na_lista(): void
    {
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'G', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert([
            ['external_id' => 5858, 'name' => 'VIVO SILVA', 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 6000, 'name' => 'REMOVIDO SILVA', 'removed' => true, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 7000, 'name' => 'SOVINCULO REMOVIDO', 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tag_group_links')->insert([
            ['external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'VIVA', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 78, 'binding_type' => 'staff', 'staff_external_id' => 6000, 'group_external_id' => 7, 'tag_code' => 'REMS', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()],
            ['external_id' => 79, 'binding_type' => 'staff', 'staff_external_id' => 7000, 'group_external_id' => 7, 'tag_code' => 'ONLYREM', 'active' => true, 'removed' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->actingAs(User::factory()->create());

        Livewire::test(StaffDirectory::class)
            ->assertSee('VIVO SILVA')
            ->assertDontSee('REMOVIDO SILVA')
            ->assertDontSee('SOVINCULO REMOVIDO');
    }

    public function test_busca_por_nome_tag_e_placa(): void
    {
        $this->seedDois();
        $this->actingAs(User::factory()->create());

        Livewire::test(StaffDirectory::class)->set('search', 'MARIA')
            ->assertSee('MARIA SILVA')->assertDontSee('ADAUTO ROCHA');
        Livewire::test(StaffDirectory::class)->set('search', '123')
            ->assertSee('ADAUTO ROCHA')->assertDontSee('MARIA SILVA');
        Livewire::test(StaffDirectory::class)->set('search', 'XYZ9990')
            ->assertSee('MARIA SILVA')->assertDontSee('ADAUTO ROCHA');
    }

    public function test_busca_por_vinculo_secundario_exibe_o_vinculo_casado(): void
    {
        DB::table('access_groups')->insert(['external_id' => 7, 'name' => 'G', 'active' => true, 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('staff')->insert(['external_id' => 5858, 'name' => 'ADAUTO', 'removed' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tag_group_links')->insert([
            // vínculo representativo (ativo) — o que a listagem mostra por padrão
            ['external_id' => 77, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'PRINCIPAL', 'active' => true, 'removed' => false, 'license_plate' => 'AAA1111', 'created_at' => now(), 'updated_at' => now()],
            // vínculo secundário (inativo) com tag/placa distintas
            ['external_id' => 78, 'binding_type' => 'staff', 'staff_external_id' => 5858, 'group_external_id' => 7, 'tag_code' => 'SECUNDARIA', 'active' => false, 'removed' => false, 'license_plate' => 'BBB2222', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->actingAs(User::factory()->create());

        // Ao buscar pela tag do vínculo secundário, a linha deve refletir esse vínculo,
        // não o representativo fixo.
        Livewire::test(StaffDirectory::class)->set('search', 'SECUNDARIA')
            ->assertSee('SECUNDARIA')
            ->assertSee('BBB2222')
            ->assertDontSee('PRINCIPAL')
            ->assertDontSee('AAA1111');
    }
}
