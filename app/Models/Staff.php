<?php

namespace App\Models;

use App\Enums\BindingType;
use App\Models\Concerns\ReadOnlyFromCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Staff extends Model
{
    use ReadOnlyFromCentral;

    protected $table = 'staff';

    protected $fillable = ['external_id', 'name', 'removed', 'synced_at'];

    protected $casts = [
        'removed' => 'boolean',
        'synced_at' => 'datetime',
    ];

    /** Todos os vínculos de funcionário desta pessoa (inclui removidos/inativos). */
    public function links(): HasMany
    {
        return $this->hasMany(TagGroupLink::class, 'staff_external_id', 'external_id')
            ->where('binding_type', BindingType::Staff->value);
    }

    /** Vínculo representativo para exibição: prioriza ativo, não-removido, mais recente. */
    public function link(): HasOne
    {
        return $this->hasOne(TagGroupLink::class, 'staff_external_id', 'external_id')
            ->where('binding_type', BindingType::Staff->value)
            ->orderBy('removed')
            ->orderByDesc('active')
            ->orderByDesc('id');
    }
}
