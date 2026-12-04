<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;

class Portaria extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = ['external_id', 'name', 'description', 'active', 'removed', 'synced_at'];

    protected $casts = [
        'active' => 'boolean',
        'removed' => 'boolean',
        'synced_at' => 'datetime',
    ];
}
