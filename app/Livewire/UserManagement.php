<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class UserManagement extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);
    }

    protected function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId)],
        ];

        // Senha obrigatória ao criar; ao editar, só valida se preenchida.
        if (! $this->editingId || $this->password !== '') {
            $rules['password'] = ['required', 'confirmed', 'min:8'];
        }

        return $rules;
    }

    public function save(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        $data = $this->validate();

        $attributes = ['name' => $data['name'], 'email' => $data['email']];

        if ($this->password !== '') {
            $attributes['password'] = Hash::make($this->password);
        }

        if ($this->editingId) {
            $this->operatorQuery()->findOrFail($this->editingId)->update($attributes);
        } else {
            User::create($attributes + ['role' => 'operator', 'active' => true]);
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        $user = $this->operatorQuery()->findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->password_confirmation = '';
        $this->resetValidation();
    }

    public function toggle(int $id): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        $user = $this->operatorQuery()->findOrFail($id);
        $user->update(['active' => ! $user->active]);
    }

    public function delete(int $id): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        $this->operatorQuery()->findOrFail($id)->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'password', 'password_confirmation']);
        $this->resetValidation();
    }

    private function operatorQuery()
    {
        return User::query()->where('role', 'operator');
    }

    public function render()
    {
        $users = $this->operatorQuery()->orderBy('name')->paginate(15);

        return view('livewire.user-management', ['users' => $users]);
    }
}
