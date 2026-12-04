<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // `artisan serve` NÃO repassa o ambiente inteiro ao processo filho `php -S`, que é quem
        // atende as requisições: ele aplica uma allowlist (ServeCommand::$passthroughVariables) e
        // apaga o resto. `APP_ENV` está nela; `APP_DEBUG` e `APP_CONFIG_CACHE` não.
        //
        // Sem isto, o filho não acha o cache de configuração e cai no `.env` do disco — que numa
        // instalação de campo ainda tem APP_DEBUG=true. O resultado é o Ignition renderizando o
        // ambiente inteiro (tokens, senha do banco) na tela do balcão da portaria. Medido; não é
        // hipótese.
        foreach (['APP_DEBUG', 'APP_CONFIG_CACHE'] as $variable) {
            if (! in_array($variable, ServeCommand::$passthroughVariables, true)) {
                ServeCommand::$passthroughVariables[] = $variable;
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
