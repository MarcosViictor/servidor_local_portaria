<?php

namespace Tests\Feature;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateOpenException;
use App\Gate\GateStatus;
use App\Models\GateAutomationChange;
use App\Models\GateEvent;
use App\Models\GateSchedule;
use App\Services\Access\GateScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GateScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(FakeRaspberryGateClient $fake): GateScheduleService
    {
        $this->app->instance(RaspberryGateClient::class, $fake);

        return $this->app->make(GateScheduleService::class);
    }

    private function schedule(Carbon $matchDay, array $attrs = []): GateSchedule
    {
        return GateSchedule::create(array_merge([
            'portaria_external_id' => 1, 'name' => 'Entrada',
            'start_time' => '07:00', 'end_time' => '08:00',
            'weekdays' => [$matchDay->isoWeekday()], 'active' => true,
        ], $attrs));
    }

    public function test_abre_no_inicio_no_dia_que_bate(): void
    {
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([1], $fake->opened);
        $this->assertSame('2026-07-06', GateSchedule::first()->last_opened_on->toDateString());
        $this->assertDatabaseHas('access_records', [
            'operator' => 'Agendamento: Entrada (abriu)', 'type' => 'manual', 'decision' => 'allowed',
        ]);
    }

    public function test_nao_reabre_no_mesmo_dia(): void
    {
        $now = Carbon::parse('2026-07-06 07:30:00');
        $this->schedule($now, ['last_opened_on' => '2026-07-06']);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened); // nem reabre, nem fecha (now < fim)
    }

    public function test_fecha_no_fim_se_abriu_hoje(): void
    {
        $now = Carbon::parse('2026-07-06 08:00:00');
        $this->schedule($now, ['last_opened_on' => '2026-07-06']);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([1], $fake->opened); // fechar = 1 pulso
        $this->assertSame('2026-07-06', GateSchedule::first()->last_closed_on->toDateString());
        $this->assertDatabaseHas('access_records', ['operator' => 'Agendamento: Entrada (fechou)']);
    }

    public function test_dia_que_nao_bate_nao_faz_nada(): void
    {
        $now = Carbon::parse('2026-07-06 07:00:00');
        $other = $now->isoWeekday() === 7 ? 1 : $now->isoWeekday() + 1;
        $this->schedule($now, ['weekdays' => [$other]]);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
    }

    public function test_inativa_nao_faz_nada(): void
    {
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now, ['active' => false]);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
    }

    public function test_catch_up_abre_atrasado_dentro_da_janela(): void
    {
        $now = Carbon::parse('2026-07-06 07:30:00'); // dentro da janela, ainda não abriu
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([1], $fake->opened);
    }

    public function test_apos_o_fim_sem_ter_aberto_nao_fecha(): void
    {
        $now = Carbon::parse('2026-07-06 08:30:00'); // após fim, last_opened_on null
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
        $this->assertNull(GateSchedule::first()->last_closed_on);
    }

    public function test_fecha_no_dia_seguinte_mesmo_sem_bater_o_weekday(): void
    {
        // Abriu ontem e o fechamento não rodou; hoje, após o fim, deve fechar —
        // mesmo que o weekday de hoje não bata com o agendamento.
        $now = Carbon::parse('2026-07-07 09:00:00'); // dia seguinte, após o fim (08:00)
        $other = $now->isoWeekday() === 7 ? 1 : $now->isoWeekday() + 1;
        $this->schedule($now, [
            'weekdays' => [$other],          // não bate com hoje de propósito
            'last_opened_on' => '2026-07-06',
            'last_closed_on' => null,
        ]);
        $fake = new FakeRaspberryGateClient;

        $this->service($fake)->run(1, $now);

        $this->assertSame([1], $fake->opened); // fechar = 1 pulso
        $this->assertSame('2026-07-07', GateSchedule::first()->last_closed_on->toDateString());
        $this->assertDatabaseHas('access_records', [
            'operator' => 'Agendamento: Entrada (fechou)', 'decision' => 'allowed',
        ]);
    }

    public function test_falha_de_pulso_nao_marca_e_loga_erro(): void
    {
        Log::shouldReceive('error')->once();
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;
        $fake->failWith(new GateOpenException('pi offline'));

        $this->service($fake)->run(1, $now);

        $this->assertNull(GateSchedule::first()->last_opened_on);
    }

    private function automacaoDesligada(): FakeRaspberryGateClient
    {
        $fake = new FakeRaspberryGateClient;
        $fake->status = new GateStatus(automationEnabled: false);

        return $fake;
    }

    public function test_automacao_desligada_nao_abre_e_descarta_a_janela(): void
    {
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = $this->automacaoDesligada();

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
        $this->assertSame('2026-07-06', GateSchedule::first()->last_opened_on->toDateString());
        $this->assertSame('2026-07-06', GateSchedule::first()->last_closed_on->toDateString());
        $this->assertDatabaseCount('access_records', 0);
    }

    public function test_automacao_desligada_nao_fecha_e_descarta_o_fechamento(): void
    {
        $now = Carbon::parse('2026-07-06 08:00:00');
        $this->schedule($now, ['last_opened_on' => '2026-07-06']);
        $fake = $this->automacaoDesligada();

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
        $this->assertSame('2026-07-06', GateSchedule::first()->last_closed_on->toDateString());
    }

    public function test_janela_descartada_nao_dispara_ao_religar(): void
    {
        $this->schedule(Carbon::parse('2026-07-06'));
        $this->service($this->automacaoDesligada())->run(1, Carbon::parse('2026-07-06 07:10:00'));

        // Religou no meio da janela e depois do fim: nada dispara atrasado.
        $fake = new FakeRaspberryGateClient;
        $fake->status = new GateStatus(automationEnabled: true);
        $this->service($fake)->run(1, Carbon::parse('2026-07-06 07:30:00'));
        $this->service($fake)->run(1, Carbon::parse('2026-07-06 08:00:00'));

        $this->assertSame([], $fake->opened);
    }

    public function test_pico_sem_estado_vale_o_ultimo_comando_desativado(): void
    {
        // Firmware que ainda não informa a automação: o relé foi desativado pela Comunicação.
        GateAutomationChange::create(['portaria_external_id' => 1, 'enabled' => false, 'operator' => 'Ana']);
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient; // status() = unknown

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
    }

    public function test_evento_em_curso_nao_confirmado_pelo_pico_suspende_as_janelas(): void
    {
        // O Pico recusou o /api/automation (firmware antigo): o início do evento não foi aplicado.
        GateEvent::create(['external_id' => 70, 'name' => 'Formatura', 'date' => '2026-07-06',
            'start_time' => '06:30', 'end_time' => '09:00', 'synced_at' => now()]);
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;
        $fake->status = new GateStatus(automationEnabled: true);

        $this->service($fake)->run(1, $now);

        $this->assertSame([], $fake->opened);
    }

    public function test_religar_manual_durante_o_evento_aplicado_libera_as_janelas(): void
    {
        GateEvent::create(['external_id' => 70, 'name' => 'Formatura', 'date' => '2026-07-06',
            'start_time' => '06:30', 'end_time' => '09:00', 'synced_at' => now(),
            'applied_start_at' => '2026-07-06 06:30:00']);
        $now = Carbon::parse('2026-07-06 07:00:00');
        $this->schedule($now);
        $fake = new FakeRaspberryGateClient;
        $fake->status = new GateStatus(automationEnabled: true);

        $this->service($fake)->run(1, $now);

        $this->assertSame([1], $fake->opened);
    }
}
