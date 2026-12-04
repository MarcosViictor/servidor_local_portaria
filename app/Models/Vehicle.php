<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = ['external_id', 'name', 'license_plate', 'model', 'removed', 'synced_at'];

    protected $casts = ['removed' => 'boolean', 'synced_at' => 'datetime'];
}
