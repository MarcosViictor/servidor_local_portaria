<?php

namespace App\Console\Commands;

use App\Catalog\SyncCatalogService;
use App\Gate\ConnectionConfig;
use Illuminate\Console\Command;
use Throwable;

class SyncCatalog extends Command
{
    protected $signature = 'portaria:sync
        {--full : Ignora o histórico e traz tudo do servidor central, removendo da portaria o que não veio}
        {--yes : Com --full, remove sem pedir confirmação}';

    protected $description = 'Busca o catálogo do servidor central (pull) e atualiza o espelho local por upsert.';

    public function handle(SyncCatalogService $service): int
    {
        $full = (bool) $this->option('full');
        $portariaId = config('central.portaria_id');

        if ($full) {
            $this->line(sprintf('Servidor central: %s (driver %s) · portaria %s', ConnectionConfig::centralBaseUrl(), config('central.catalog_driver'), $portariaId));
        }

        try {
            $run = $service->sync(full: $full, confirmPrune: function (array $pending) {
                $this->warn('Registros na portaria que NÃO vieram do servidor central:');
                $this->table(['Tabela', 'Quantidade'], collect($pending)->map(fn ($n, $k) => [$k, $n])->values()->all());

                return $this->option('yes') || $this->confirm('Remover esses registros da portaria?');
            });
        } catch (Throwable $e) {
            $this->error('Falha na sincronização: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Sincronização concluída: '.json_encode($run->counts));

        // Carga completa sem grupos quase sempre é vínculo faltando no servidor central, não falha da portaria.
        if ($run->updated_since === null && $run->counts['groups'] === 0) {
            $this->warn("O servidor central não devolveu nenhum grupo para a portaria {$portariaId}. Confira no servidor central se há grupos ativos vinculados a ela.");
        }

        return self::SUCCESS;
    }
}
