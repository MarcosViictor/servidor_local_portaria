<?php

namespace Tests\Unit;

use App\Gate\Clients\HttpRaspberryGateClient;
use App\Gate\Exceptions\GateAutomationException;
use App\Gate\Exceptions\GateOpenException;
use App\Gate\GateStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpRaspberryGateClientTest extends TestCase
{
    private function client(?string $secret = null): HttpRaspberryGateClient
    {
        return new HttpRaspberryGateClient(
            host: '192.168.0.50:8080',
            openPath: '/open',
            secret: $secret,
            timeoutSeconds: 5,
        );
    }

    public function test_posts_to_open_url_with_portaria_body(): void
    {
        Http::fake(['*' => Http::response(['opened' => true])]);

        $this->client()->open(1);

        Http::assertSent(fn ($req) => $req->url() === 'http://192.168.0.50:8080/open'
            && $req->method() === 'POST'
            && $req['portaria'] === 1
        );
    }

    public function test_sends_authorization_header_only_when_secret_configured(): void
    {
        Http::fake(['*' => Http::response(['opened' => true])]);

        $this->client('meu-segredo')->open(1);

        Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'meu-segredo'));
    }

    public function test_omits_authorization_header_when_no_secret(): void
    {
        Http::fake(['*' => Http::response(['opened' => true])]);

        $this->client(null)->open(1);

        Http::assertSent(fn ($req) => ! $req->hasHeader('Authorization'));
    }

    public function test_throws_gate_open_exception_on_non_2xx(): void
    {
        Http::fake(['*' => Http::response('nope', 500)]);

        $this->expectException(GateOpenException::class);
        $this->client()->open(1);
    }

    public function test_throws_gate_open_exception_on_connection_error(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->expectException(GateOpenException::class);
        $this->client()->open(1);
    }

    public function test_health_true_on_200(): void
    {
        Http::fake(['*/health' => Http::response(['status' => 'ok'])]);

        $this->assertTrue($this->client()->health());

        Http::assertSent(fn ($req) => $req->url() === 'http://192.168.0.50:8080/health'
            && $req->method() === 'GET');
    }

    public function test_health_false_on_500(): void
    {
        Http::fake(['*/health' => Http::response('erro', 500)]);

        $this->assertFalse($this->client()->health());
    }

    public function test_health_false_on_connection_error(): void
    {
        Http::fake(['*/health' => fn () => throw new ConnectionException('timeout')]);

        $this->assertFalse($this->client()->health());
    }

    /** Corpo do GET /api/status como o firmware monta (main.py). */
    private function picoBody(string $hall = 'Aberto', bool $clear = true, string $barrierLabel = 'Acesso livre', bool $busy = false): array
    {
        return [
            'sensors' => [
                'barrier' => ['clear' => $clear, 'label' => $barrierLabel],
                'hall' => ['label' => $hall, 'state' => $hall, 'is_closed' => $hall === 'Fechado'],
                'pins' => [],
            ],
            'readers' => [
                ['direction' => 'entrada', 'uart' => 1, 'rx_pin' => 5, 'ready' => true, 'last_tag' => 'E2801170AB', 'timestamp' => 1234],
                ['direction' => 'saida', 'uart' => 0, 'rx_pin' => 1, 'ready' => true, 'last_tag' => 'Nenhuma', 'timestamp' => 0],
            ],
            'wifi' => [],
            'relay' => ['is_busy' => $busy, 'relay_pin' => 16, 'gate_open_duration' => 5, 'last_status' => 'Pronto'],
            'relogio' => ['sincronizado' => false, 'agora_unix' => null],
        ];
    }

    public function test_status_le_o_api_status_do_pico(): void
    {
        Http::fake(['*' => Http::response($this->picoBody(hall: 'Em movimento', busy: true))]);

        $status = $this->client()->status();

        $this->assertTrue($status->online);
        $this->assertSame(GateStatus::GATE_MOVING, $status->gate);
        $this->assertTrue($status->relayActive);
        Http::assertSent(fn ($r) => $r->method() === 'GET' && $r->url() === 'http://192.168.0.50:8080/api/status');
    }

    public function test_status_offline_quando_o_pico_responde_erro(): void
    {
        Http::fake(['*' => Http::response('nope', 500)]);

        $this->assertFalse($this->client()->status()->online);
    }

    public function test_status_offline_quando_o_pico_nao_responde(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->assertFalse($this->client()->status()->online);
    }

    public function test_set_automation_posta_o_estado_com_o_segredo(): void
    {
        Http::fake(['*' => Http::response(['enabled' => false])]);

        $this->client('meu-segredo')->setAutomation(false);

        Http::assertSent(fn ($req) => $req->url() === 'http://192.168.0.50:8080/api/automation'
            && $req->method() === 'POST'
            && $req['enabled'] === false
            && $req->hasHeader('Authorization', 'meu-segredo')
        );
    }

    public function test_set_automation_lanca_em_resposta_nao_2xx(): void
    {
        Http::fake(['*' => Http::response('Not Found', 404)]);

        $this->expectException(GateAutomationException::class);
        $this->client()->setAutomation(true);
    }

    public function test_set_automation_lanca_quando_o_pico_nao_responde(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(GateAutomationException::class);
        $this->client()->setAutomation(false);
    }
}
