<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectionSettings extends Model
{
    protected $fillable = ['portaria_external_id', 'raspberry_host', 'central_base_url'];

    /** Linha da portaria desta instância (cria vazia se não existir). */
    public static function current(): self
    {
        return self::forPortaria((int) config('central.portaria_id'));
    }

    public static function forPortaria(int $portariaExternalId): self
    {
        return self::firstOrCreate(['portaria_external_id' => $portariaExternalId]);
    }
}
