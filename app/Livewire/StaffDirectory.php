<?php

namespace App\Livewire;

use App\Models\Staff;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class StaffDirectory extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $escaped = addcslashes($this->search, '%_\\');
        $term = '%'.$escaped.'%';

        $staff = Staff::query()
            ->where('removed', false)
            ->whereHas('links', fn ($l) => $l->where('removed', false))
            ->with(['link.group.gateLinks.portaria'])
            ->when($this->search !== '', fn ($q) => $q
                // Vínculos que casam com o termo (tag/placa), para a view refletir o
                // vínculo buscado em vez do representativo fixo.
                ->with(['links' => fn ($l) => $l
                    ->where('removed', false)
                    ->where(fn ($m) => $m->where('tag_code', 'like', $term)->orWhere('license_plate', 'like', $term))
                    ->orderByDesc('active')
                    ->orderByDesc('id')
                    ->with('group.gateLinks.portaria'),
                ])
                ->where(function ($qq) use ($term) {
                    $qq->where('name', 'like', $term)
                        ->orWhereHas('links', fn ($l) => $l->where('tag_code', 'like', $term)->orWhere('license_plate', 'like', $term));
                }))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.staff-directory', ['staff' => $staff]);
    }
}
