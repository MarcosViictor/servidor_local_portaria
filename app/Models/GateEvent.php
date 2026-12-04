<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Evento do servidor central que desativa o relé desta portaria. As colunas do servidor central vêm só pelo
 * sync; applied_start_at/applied_end_at são o controle local do EventAutomationService.
 */
class GateEvent extends Model
{
    protected $fillable = [
        'external_id', 'name', 'date', 'start_time', 'end_time', 'removed', 'synced_at',
        'applied_start_at', 'applied_end_at',
    ];

    protected $casts = [
        'date' => 'date',
        'removed' => 'boolean',
        'synced_at' => 'datetime',
        'applied_start_at' => 'datetime',
        'applied_end_at' => 'datetime',
    ];

    /** [início, fim) no horário local; fim <= início ⇒ termina no dia seguinte. */
    public function window(): array
    {
        $start = Carbon::parse($this->date->toDateString().' '.$this->start_time);
        $end = Carbon::parse($this->date->toDateString().' '.$this->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    public function isActiveAt(CarbonInterface $now): bool
    {
        [$start, $end] = $this->window();

        return $now->greaterThanOrEqualTo($start) && $now->lessThan($end);
    }

    /**
     * Evento em curso cujo início o Pico não confirmou (recusou o /api/automation ou foi
     * remarcado): o relé pode estar habilitado sem que ninguém o tenha religado.
     */
    public static function unconfirmedActive(CarbonInterface $now): ?self
    {
        // Hoje e ontem (o de ontem pode cruzar a meia-noite); fim até 23:59:59 pelo cast `date`.
        return self::query()
            ->where('removed', false)
            ->whereBetween('date', [$now->copy()->subDay()->toDateString(), $now->toDateString().' 23:59:59'])
            ->get()
            ->first(fn (self $e) => $e->isActiveAt($now) && ! $e->startApplied());
    }

    /** O desligamento do início atual da janela está em vigor (religar manual não o desfaz). */
    public function startApplied(): bool
    {
        return $this->applied_start_at?->equalTo($this->window()[0]) === true && $this->applied_end_at === null;
    }
}
