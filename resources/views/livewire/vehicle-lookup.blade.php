<div>
    <div class="page-head">
        <div>
            <h1 class="page-title">Veículos liberados</h1>
            <p class="page-sub">Cadastros sincronizados do servidor central — somente leitura</p>
        </div>
    </div>

    <div class="search-field mb-4">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" wire:model.live.debounce.300ms="search" class="form-control"
               placeholder="Buscar por placa, nome ou modelo…">
    </div>

    <div class="data-card">
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Placa</th>
                        <th>Veículo</th>
                        <th>Tag</th>
                        <th>Grupo</th>
                        <th>Portarias liberadas</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($links as $link)
                        <tr>
                            <td>
                                @if ($link->vehicle?->license_plate)
                                    <span class="id-chip">{{ $link->vehicle->license_plate }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $link->vehicle?->name ?? '—' }}</div>
                                @if ($link->vehicle?->model)
                                    <div class="muted" style="font-size:.82rem">{{ $link->vehicle->model }}</div>
                                @endif
                            </td>
                            <td><span class="id-chip">{{ $link->tag_code ?? '—' }}</span></td>
                            <td>{{ $link->group?->name ?? '—' }}</td>
                            <td>
                                @forelse ($link->group?->portarias ?? [] as $portaria)
                                    <span class="gate-chip">{{ $portaria->name }}</span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="tag {{ $link->active ? 'tag-ok' : 'tag-muted' }}">
                                    {{ $link->active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                                <div>Nenhum veículo encontrado</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($links->hasPages())
        <div class="mt-3">{{ $links->links() }}</div>
    @endif
</div>
