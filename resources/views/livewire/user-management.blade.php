<div>
    <div class="page-head">
        <div>
            <h1 class="page-title">Usuários</h1>
            <p class="page-sub">Operadores (porteiros) da portaria</p>
        </div>
    </div>

    <div class="data-card mb-4" style="padding:1.25rem">
        <h2 class="h6 mb-3">{{ $editingId ? 'Editar operador' : 'Novo operador' }}</h2>
        <form wire:submit="save" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nome</label>
                <input type="text" wire:model="name" class="form-control">
                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">E-mail</label>
                <input type="email" wire:model="email" class="form-control">
                @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Senha{{ $editingId ? ' (deixe em branco para manter)' : '' }}</label>
                <input type="password" wire:model="password" class="form-control">
                @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Confirmar senha</label>
                <input type="password" wire:model="password_confirmation" class="form-control">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $editingId ? 'Salvar' : 'Cadastrar' }}</button>
                @if ($editingId)
                    <button type="button" wire:click="resetForm" class="btn btn-outline-secondary">Cancelar</button>
                @endif
            </div>
        </form>
    </div>

    <div class="data-card">
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Situação</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span class="tag {{ $user->active ? 'tag-ok' : 'tag-muted' }}">
                                    {{ $user->active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button wire:click="edit({{ $user->id }})" class="btn btn-sm btn-outline-primary">Editar</button>
                                    <button wire:click="toggle({{ $user->id }})" class="btn btn-sm btn-outline-secondary">
                                        {{ $user->active ? 'Desativar' : 'Ativar' }}
                                    </button>
                                    <button wire:click="delete({{ $user->id }})" wire:confirm="Excluir este operador?" class="btn btn-sm btn-outline-danger">Excluir</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">
                                <div>Nenhum operador cadastrado</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($users->hasPages())
        <div class="mt-3">{{ $users->links() }}</div>
    @endif
</div>
