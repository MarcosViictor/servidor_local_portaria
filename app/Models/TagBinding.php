<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TagBinding extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = [
        'external_id', 'tag_external_id', 'binding_type', 'staff_external_id', 'vehicle_external_id', 'active', 'synced_at',
    ];

    protected $casts = [
        'active' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_external_id', 'external_id');
    }

    public function vehicleProfile(): HasOne
    {
        return $this->hasOne(TagVehicleProfile::class, 'tag_binding_external_id', 'external_id');
    }
}
