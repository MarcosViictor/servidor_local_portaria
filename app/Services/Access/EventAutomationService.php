<?php

namespace App\Services\Access;

use App\Models\GateEvent;
use Carbon\CarbonInterface;

/**
 * Desativa o relé no início de cada evento e o reativa no fim, a partir do espelho
 * local — funciona com o servidor central fora do ar. Cada virada é aplicada uma vez: a ação manual vale
 * até a próxima virada (religar durante o evento não é desfeito).
 */
class EventAutomationService
{
    public function __construct(private GateAutomationService $automation) {}

    public function run(int $portariaId, CarbonInterface $now): void
    {
        // O fim vai até 23:59:59 porque o cast `date` grava '...00:00:00' (SQLite), que passaria de '...' puro.
        // Eventos de hoje e de ontem (o de ontem pode cruzar a meia-noite) e os com desligamento em curso.
        $events = GateEvent::query()
            ->where(fn ($q) => $q
                ->whereBetween('date', [$now->copy()->subDay()->toDateString(), $now->toDateString().' 23:59:59'])
                ->orWhere(fn ($q) => $q->whereNotNull('applied_start_at')->whereNull('applied_end_at')))
            ->get();

        $active = $events->filter(fn (GateEvent $e) => ! $e->removed && $e->isActiveAt($now));

        // FIM: desligamento em curso cujo evento não está mais na janela (acabou, foi removido ou remarcado).
        foreach ($events as $e) {
            if ($e->applied_start_at === null || $e->applied_end_at !== null || $active->contains($e)) {
                continue;
            }
            // Outro evento em curso: o relé continua desativado; só encerra este.
            if ($active->isNotEmpty() || $this->automation->set(true, $e->name, $portariaId, 'evento')) {
                $e->update(['applied_end_at' => $now]);
            }
        }

        // INÍCIO: evento em curso cujo início (atual) não está aplicado — nunca foi, foi remarcado
        // ou foi encerrado (removido e restaurado na mesma janela).
        foreach ($active as $e) {
            if ($e->startApplied()) {
                continue;
            }
            [$start] = $e->window();
            if ($this->automation->set(false, $e->name, $portariaId, 'evento')) {
                $e->update(['applied_start_at' => $start, 'applied_end_at' => null]);
            }
        }
    }
}
