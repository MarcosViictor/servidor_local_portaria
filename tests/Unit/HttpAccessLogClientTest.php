<?php

namespace Tests\Unit;

use App\Outbox\Clients\HttpAccessLogClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class HttpAccessLogClientTest extends TestCase
{
    private function client(): HttpAccessLogClient
    {
        return new HttpAccessLogClient(
            baseUrl: 'https://central.example.com',
            accessLogPath: '/api/gate/access-logs',
            authHeaderValue: 'central',
            portariaId: 7,
        );
    }

    public function test_posts_to_path_with_headers_and_logs_envelope(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'accepted' => [1], 'rejected' => []])]);

        $this->client()->send([['id' => 1, 'decision' => 'allowed']]);

        Http::assertSent(fn ($request) => $request->url() === 'https://central.example.com/api/gate/access-logs'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'central')
            && $request->hasHeader('X-Portaria-Id', '7')
            && $request['logs'] === [['id' => 1, 'decision' => 'allowed']]
        );
    }

    public function test_parses_accepted_and_rejected(): void
    {
        Http::fake(['*' => Http::response([
            'success' => true,
            'accepted' => [12345, 12346],
            'rejected' => [['source_id' => 12347, 'reason' => 'operator é obrigatório quando type=manual']],
        ])]);

        $ack = $this->client()->send([['id' => 12345]]);

        $this->assertSame([12345, 12346], $ack->accepted);
        $this->assertSame(12347, $ack->rejected[0]['source_id']);
        $this->assertSame('operator é obrigatório quando type=manual', $ack->rejected[0]['reason']);
    }

    public function test_throws_on_401(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Unauthorized'], 401)]);
        $this->expectException(RequestException::class);
        $this->client()->send([['id' => 1]]);
    }

    public function test_throws_on_422(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Unprocessable'], 422)]);
        $this->expectException(RequestException::class);
        $this->client()->send([['id' => 1]]);
    }

    public function test_rejects_envelope_without_success_true(): void
    {
        Http::fake(['*' => Http::response(['accepted' => [1], 'rejected' => []])]);
        $this->expectException(RuntimeException::class);
        $this->client()->send([['id' => 1]]);
    }

    public function test_rejects_envelope_with_accepted_not_int_array(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'accepted' => 'nope'])]);
        $this->expectException(RuntimeException::class);
        $this->client()->send([['id' => 1]]);
    }

    public function test_rejects_envelope_with_rejected_not_array(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'accepted' => [1], 'rejected' => 'nope'])]);
        $this->expectException(RuntimeException::class);
        $this->client()->send([['id' => 1]]);
    }
}
