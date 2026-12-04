<?php

namespace App\Livewire;

use App\Enums\BindingType;
use App\Models\TagGroupLink;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class VehicleLookup extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $links = TagGroupLink::query()
            ->where('binding_type', BindingType::Vehicle->value)
            ->where('removed', false)
            ->with(['vehicle', 'group.portarias'])
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('tag_code', 'like', $like)
                        ->orWhereHas('vehicle', function ($vehicle) use ($like) {
                            $vehicle->where('license_plate', 'like', $like)
                                ->orWhere('name', 'like', $like)
                                ->orWhere('model', 'like', $like);
                        });
                });
            })
            ->orderByDesc('active')
            ->paginate(15);

        return view('livewire.vehicle-lookup', ['links' => $links]);
    }
}
