<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccessGroup extends Model
{
    use ReadOnlyFromCentral;

    protected $table = 'access_groups';

    protected $fillable = ['external_id', 'name', 'description', 'active', 'removed', 'synced_at'];

    protected $casts = [
        'active' => 'boolean',
        'removed' => 'boolean',
        'synced_at' => 'datetime',
    ];

    /**
     * Portarias que o grupo libera, pelo pivot group_gate_links (chaveado por external_id).
     * Só vínculos e portarias vigentes (removed = false).
     */
    public function portarias(): BelongsToMany
    {
        return $this->belongsToMany(
            Portaria::class,
            'group_gate_links',
            'group_external_id',
            'gate_external_id',
            'external_id',
            'external_id',
        )->wherePivot('removed', false)->where('portarias.removed', false);
    }

    public function gateLinks(): HasMany
    {
        return $this->hasMany(GroupGateLink::class, 'group_external_id', 'external_id')->where('removed', false);
    }
}
