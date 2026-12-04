<?php

namespace App\Providers;

use App\Gate\Clients\FakeRaspberryGateClient;
use App\Gate\Clients\HttpRaspberryGateClient;
use App\Gate\ConnectionConfig;
use App\Gate\Contracts\RaspberryGateClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class RaspberryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // resolve() roda por request (lazy no closure): config salva na UI vale já no
        // próximo request sob PHP-FPM. Sob Octane, exigiria restart do worker.
        $this->app->singleton(RaspberryGateClient::class, function () {
            $config = ConnectionConfig::raspberry();

            if (($config['driver'] ?? 'fake') === 'http') {
                return new HttpRaspberryGateClient(
                    host: (string) $config['host'],
                    openPath: $config['open_path'],
                    secret: $config['secret'] ?: null,
                    timeoutSeconds: $config['timeout_seconds'],
                );
            }

            // Em produção o fake é acionamento simulado: nada abre de verdade e o
            // dashboard mostraria "Portão acionado" falso. Avisa alto para não confiar nisso.
            if ($this->app->environment('production')) {
                Log::warning('Raspberry em MODO SIMULAÇÃO (driver fake) em produção: as aberturas de portão NÃO são reais.', [
                    'portaria' => (int) config('central.portaria_id'),
                ]);
            }

            return new FakeRaspberryGateClient;
        });
    }
}
