<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagVehicleProfile extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = [
        'external_id', 'tag_binding_external_id', 'license_plate', 'model', 'brand', 'color', 'notes', 'synced_at',
    ];

    protected $casts = ['synced_at' => 'datetime'];

    public function binding(): BelongsTo
    {
        return $this->belongsTo(TagBinding::class, 'tag_binding_external_id', 'external_id');
    }
}
