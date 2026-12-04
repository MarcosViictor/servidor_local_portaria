<?php

namespace App\Services\Access;

use App\Gate\Contracts\RaspberryGateClient;
use App\Gate\Exceptions\GateAutomationException;
use App\Gate\GateStatus;
use App\Models\GateAutomationChange;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Automação do relé no Pico, usada pela tela Portaria e pela Comunicação.
 * Desligada, o Pico só pulsa pelo /open.
 */
class GateAutomationService
{
    /** Leitura do /api/status compartilhada pelas telas (o Pico atende uma requisição por vez). */
    public const STATUS_CACHE_KEY = 'gate-live-status';

    private const CACHE_SECONDS = 1;

    /**
     * Pico fora do ar: cada tentativa prende o `artisan serve` (um processo só) até o timeout,
     * atrasando inclusive as consultas de tag do próprio Pico. Só tenta de novo depois disso.
     */
    private const OFFLINE_RETRY_SECONDS = 15;

    public function __construct(private RaspberryGateClient $raspberry) {}

    public function status(): GateStatus
    {
        $gate = Cache::get(self::STATUS_CACHE_KEY);

        if (! $gate instanceof GateStatus) {
            $gate = $this->raspberry->status();
            Cache::put(self::STATUS_CACHE_KEY, $gate, $gate->online ? self::CACHE_SECONDS : self::OFFLINE_RETRY_SECONDS);
        }

        return $gate;
    }

    /**
     * Estado da automação: o que o Pico informa; firmware que ainda não informa → o último
     * comando registrado aqui; nenhum → ligada (o padrão do Pico).
     */
    public function enabled(GateStatus $status, int $portariaId): bool
    {
        return $status->automationEnabled
            ?? GateAutomationChange::latestFor($portariaId)?->enabled
            ?? true;
    }

    /** Manda o estado ao Pico e só registra o que ele confirmou. */
    public function set(bool $enabled, string $operator, int $portariaId, string $source = 'manual'): bool
    {
        try {
            $this->raspberry->setAutomation($enabled);
        } catch (GateAutomationException $e) {
            Log::error('Falha ao mudar a automação do relé', [
                'operator' => $operator, 'enabled' => $enabled, 'source' => $source, 'erro' => $e->getMessage(),
            ]);

            return false;
        }

        GateAutomationChange::create([
            'portaria_external_id' => $portariaId, 'enabled' => $enabled, 'source' => $source, 'operator' => $operator,
        ]);
        Cache::forget(self::STATUS_CACHE_KEY); // as telas refletem o estado novo já no próximo render

        return true;
    }
}
