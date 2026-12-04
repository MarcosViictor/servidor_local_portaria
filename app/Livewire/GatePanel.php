<?php

namespace App\Livewire;

use App\Enums\AccessDecision;
use App\Models\AccessRecord;
use App\Models\GateSchedule;
use App\Services\Access\ManualGateService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GatePanel extends Component
{
    private const RECENT_LIMIT = 30;

    public function openGate(ManualGateService $service): void
    {
        $ok = $service->open((string) auth()->user()->name, (int) config('central.portaria_id'));

        session()->flash(
            $ok ? 'gate_success' : 'gate_error',
            $ok ? 'Portão acionado.' : 'Falha ao abrir o portão. Tente novamente.',
        );
    }

    public function render()
    {
        return view('livewire.gate-panel', [
            'schedules' => $this->todaySchedules(),
            'recent' => $this->recentAccesses(),
        ]);
    }

    /** @return list<array{name:string,open:string,close:string}> */
    private function todaySchedules(): array
    {
        $iso = now()->isoWeekday();

        return GateSchedule::active()
            ->where('portaria_external_id', (int) config('central.portaria_id'))
            ->orderBy('start_time')
            ->get()
            ->filter(fn (GateSchedule $s) => in_array($iso, $s->weekdays, true))
            ->map(fn (GateSchedule $s) => [
                'name' => $s->name,
                'open' => $s->start_time->format('H:i'),
                'close' => $s->end_time->format('H:i'),
            ])
            ->values()
            ->all();
    }

    /** @return list<array{icon:string,name:string,sub:string,time:string,allowed:bool}> */
    private function recentAccesses(): array
    {
        return AccessRecord::query()
            ->with(['tagGroupLink.staff', 'tagGroupLink.vehicle'])
            ->orderByDesc('decided_at')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(function (AccessRecord $r) {
                [$icon, $name, $sub] = $r->identification();

                return [
                    'icon' => $icon,
                    'name' => $name,
                    'sub' => $sub,
                    'time' => $r->decided_at?->format('H:i') ?? '—',
                    'allowed' => $r->decision === AccessDecision::Allowed,
                ];
            })
            ->all();
    }
}
