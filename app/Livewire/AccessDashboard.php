<?php

namespace App\Livewire;

use App\Models\AccessRecord;
use App\Services\Access\ManualGateService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class AccessDashboard extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'data', except: '')]
    public string $date = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'date'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'date']);
        $this->resetPage();
    }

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
        $records = AccessRecord::query()
            ->with(['tagGroupLink.staff', 'tagGroupLink.vehicle'])
            ->when(trim($this->search) !== '', function ($query) {
                $like = '%'.addcslashes(trim($this->search), '%_\\').'%';

                // Nome de quem passou: funcionário, veículo (nome/placa/modelo), operador da
                // abertura manual ou a própria tag.
                $query->where(fn ($q) => $q
                    ->where('tag_code', 'like', $like)
                    ->orWhere('operator', 'like', $like)
                    ->orWhereHas('tagGroupLink', fn ($link) => $link
                        ->where('license_plate', 'like', $like)
                        ->orWhere('model', 'like', $like)
                        ->orWhereHas('staff', fn ($staff) => $staff->where('name', 'like', $like))
                        ->orWhereHas('vehicle', fn ($vehicle) => $vehicle
                            ->where('name', 'like', $like)
                            ->orWhere('license_plate', 'like', $like))));
            })
            ->when($this->validDate(), fn ($query) => $query->whereDate('decided_at', $this->date))
            ->orderByDesc('decided_at')
            ->paginate(15);

        return view('livewire.access-dashboard', [
            'records' => $records,
            'markedDays' => $this->daysWithAccesses(),
        ]);
    }

    /** Dias com algum registro no último ano, para o ponto do calendário. */
    private function daysWithAccesses(): array
    {
        return AccessRecord::query()
            ->where('decided_at', '>=', now()->subYear()->startOfDay())
            ->selectRaw('DATE(decided_at) as day')
            ->distinct()
            ->pluck('day')
            ->map(fn ($day) => substr((string) $day, 0, 10))
            ->all();
    }

    private function validDate(): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date) === 1;
    }
}
