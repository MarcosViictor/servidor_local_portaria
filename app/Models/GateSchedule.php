<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GateSchedule extends Model
{
    protected $fillable = [
        'portaria_external_id', 'name', 'start_time', 'end_time',
        'weekdays', 'active', 'last_opened_on', 'last_closed_on',
    ];

    protected $casts = [
        'weekdays' => 'array',
        'active' => 'boolean',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'last_opened_on' => 'date',
        'last_closed_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
