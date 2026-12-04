<?php

namespace App\Models;

use App\Enums\BindingType;
use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagGroupLink extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = [
        'external_id', 'binding_type', 'vehicle_external_id', 'staff_external_id', 'visitor_name', 'group_external_id',
        'tag_code', 'active', 'starts_on', 'expires_on', 'removed', 'license_plate', 'model', 'brand', 'color', 'notes', 'synced_at',
    ];

    protected $casts = [
        'binding_type' => BindingType::class,
        'active' => 'boolean',
        'starts_on' => 'date',
        'expires_on' => 'date',
        'removed' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(AccessGroup::class, 'group_external_id', 'external_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_external_id', 'external_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_external_id', 'external_id');
    }
}
