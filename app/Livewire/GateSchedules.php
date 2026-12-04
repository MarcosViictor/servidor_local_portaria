<?php

namespace App\Livewire;

use App\Models\GateSchedule;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GateSchedules extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $start_time = '';

    public string $end_time = '';

    public array $weekdays = [];

    public bool $active = true;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->ensureCanManage();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Informe o nome.',
            'start_time.required' => 'Informe a hora de abertura.',
            'end_time.required' => 'Informe a hora de fechamento.',
            'end_time.after' => 'O fechamento deve ser depois da abertura.',
            'weekdays.required' => 'Escolha pelo menos um dia.',
            'weekdays.min' => 'Escolha pelo menos um dia.',
        ];
    }

    public function save(): void
    {
        $this->ensureCanManage();
        $data = $this->validate();
        $data['portaria_external_id'] = (int) config('central.portaria_id');
        $data['weekdays'] = array_map('intval', $data['weekdays']);

        if ($this->editingId) {
            GateSchedule::findOrFail($this->editingId)->update($data);
        } else {
            GateSchedule::create($data);
        }

        $this->resetForm();
        session()->flash('schedules_success', 'Agendamento salvo.');
    }

    public function create(): void
    {
        $this->ensureCanManage();
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->ensureCanManage();
        $this->resetValidation();
        $schedule = GateSchedule::findOrFail($id);
        $this->editingId = $schedule->id;
        $this->name = $schedule->name;
        $this->start_time = $schedule->start_time->format('H:i');
        $this->end_time = $schedule->end_time->format('H:i');
        $this->weekdays = $schedule->weekdays;
        $this->active = $schedule->active;
        $this->showForm = true;
    }

    public function delete(int $id): void
    {
        $this->ensureCanManage();
        GateSchedule::findOrFail($id)->delete();
        $this->resetForm();
    }

    public function toggle(int $id): void
    {
        $this->ensureCanManage();
        $schedule = GateSchedule::findOrFail($id);
        $schedule->update(['active' => ! $schedule->active]);
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'start_time', 'end_time', 'weekdays', 'active', 'showForm']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.gate-schedules', [
            'schedules' => GateSchedule::where('portaria_external_id', (int) config('central.portaria_id'))
                ->orderBy('start_time')->get(),
        ]);
    }

    private function ensureCanManage(): void
    {
        abort_unless(Gate::allows('manage-settings'), 403);
    }
}
