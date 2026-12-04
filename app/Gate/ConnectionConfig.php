<?php

namespace App\Gate;

use App\Models\ConnectionSettings;
use Throwable;

final class ConnectionConfig
{
    /** Chave de memoização da linha por request (boxed p/ representar o null do fallback). */
    private const SETTINGS_CACHE = 'gate.connection_settings';

    /**
     * Config efetiva do Raspberry: host vem do banco (da portaria) sobre .env;
     * driver/secret/open_path/timeout vêm SÓ do .env (não editáveis na UI).
     *
     * @return array{host:?string,open_path:string,secret:?string,timeout_seconds:int,driver:string}
     */
    public static function raspberry(): array
    {
        $settings = self::settings();

        return [
            'host' => ($settings?->raspberry_host ?: null) ?? config('raspberry.host'),
            'secret' => config('raspberry.secret'),
            'driver' => config('raspberry.driver', 'fake'),
            'open_path' => config('raspberry.open_path', '/open'),
            'timeout_seconds' => (int) config('raspberry.timeout_seconds', 5),
        ];
    }

    /** URL base do servidor central: banco (da portaria) sobre .env. */
    public static function centralBaseUrl(): ?string
    {
        return (self::settings()?->central_base_url ?: null) ?? config('central.base_url');
    }

    private static function settings(): ?ConnectionSettings
    {
        $app = app();

        // Memoiza por request (a app é reconstruída a cada teste, então não vaza entre eles).
        // Boxed em array para poder memoizar também o null (fallback p/ .env).
        if (! $app->bound(self::SETTINGS_CACHE)) {
            $app->instance(self::SETTINGS_CACHE, [self::querySettings()]);
        }

        return $app->make(self::SETTINGS_CACHE)[0];
    }

    private static function querySettings(): ?ConnectionSettings
    {
        // Sem Schema::hasTable (evita ir ao information_schema todo request): se a tabela
        // não existir, o query lança QueryException e o catch abaixo cai no fallback do .env.
        try {
            return ConnectionSettings::query()
                ->where('portaria_external_id', (int) config('central.portaria_id'))
                ->first();
        } catch (Throwable) {
            return null;
        }
    }
}
