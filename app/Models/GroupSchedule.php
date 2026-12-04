<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;

class GroupSchedule extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = ['external_id', 'group_external_id', 'weekday', 'start_time', 'end_time', 'removed', 'synced_at'];

    protected $casts = ['removed' => 'boolean', 'synced_at' => 'datetime'];
}
