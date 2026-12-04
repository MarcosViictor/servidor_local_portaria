<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupGateLink extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = ['external_id', 'group_external_id', 'gate_external_id', 'removed', 'synced_at'];

    protected $casts = ['removed' => 'boolean', 'synced_at' => 'datetime'];

    public function portaria(): BelongsTo
    {
        return $this->belongsTo(Portaria::class, 'gate_external_id', 'external_id');
    }
}
