<?php

namespace App\Models;

use App\Enums\SyncStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class SyncRun extends Model
{
    protected $fillable = [
        'status', 'started_at', 'finished_at', 'updated_since', 'synced_through', 'counts', 'error_message',
    ];

    protected $casts = [
        'status' => SyncStatus::class,
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'counts' => 'array',
    ];

    /**
     * Fronteira do delta vinda do servidor central — sempre gravada/lida em UTC, independente
     * do APP_TIMEZONE. Sem isso, o cast datetime reinterpretaria o valor no fuso
     * da app na leitura, deslocando o X-Since do próximo sync e pulando registros.
     */
    protected function syncedThrough(): Attribute
    {
        return $this->utcInstant();
    }

    protected function updatedSince(): Attribute
    {
        return $this->utcInstant();
    }

    private function utcInstant(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null ? Carbon::parse($value, 'UTC') : null,
            set: fn ($value) => $value !== null ? Carbon::parse($value)->utc()->format('Y-m-d H:i:s') : null,
        );
    }
}
