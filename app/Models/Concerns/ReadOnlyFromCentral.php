<?php

namespace App\Models\Concerns;

use RuntimeException;

/**
 * Espelho read-only do catálogo do servidor central. Escrita só pelo SyncCatalogService via upsert
 * (que não dispara eventos de model). Qualquer save()/delete() ad-hoc é bloqueado.
 */
trait ReadOnlyFromCentral
{
    public static function bootReadOnlyFromCentral(): void
    {
        $blocker = function () {
            throw new RuntimeException(
                'Cadastro espelhado do servidor central é read-only; use o SyncCatalogService.'
            );
        };

        static::saving($blocker);
        static::deleting($blocker);
    }
}
