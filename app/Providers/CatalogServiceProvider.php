<?php

namespace App\Providers;

use App\Catalog\Clients\FakeCatalogClient;
use App\Catalog\Clients\HttpCatalogClient;
use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use App\Gate\ConnectionConfig;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogClient::class, function ($app) {
            $config = $app['config']['central'];

            if (($config['catalog_driver'] ?? 'fake') === 'http') {
                return new HttpCatalogClient(
                    // base_url pode ser sobreposto por portaria na UI (banco ?: .env)
                    baseUrl: (string) ConnectionConfig::centralBaseUrl(),
                    catalogPath: $config['catalog_path'],
                    authHeaderValue: $config['catalog_auth_header_value'],
                    portariaId: $config['portaria_id'],
                );
            }

            return new FakeCatalogClient(CatalogSnapshot::empty());
        });
    }
}
