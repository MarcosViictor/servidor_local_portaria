<?php

namespace App\Models;

use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tag extends Model
{
    use ReadOnlyFromCentral;

    protected $fillable = ['external_id', 'code', 'active', 'synced_at'];

    protected $casts = [
        'active' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function bindings(): HasMany
    {
        return $this->hasMany(TagBinding::class, 'tag_external_id', 'external_id');
    }
}
