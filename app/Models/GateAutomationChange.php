<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Registro de cada vez que a automação do relé foi ligada ou desligada pelo servidor local de portaria. */
class GateAutomationChange extends Model
{
    protected $fillable = ['portaria_external_id', 'enabled', 'source', 'operator'];

    protected $casts = ['enabled' => 'boolean'];

    public static function latestFor(int $portariaId): ?self
    {
        return self::where('portaria_external_id', $portariaId)->latest('id')->first();
    }
}
