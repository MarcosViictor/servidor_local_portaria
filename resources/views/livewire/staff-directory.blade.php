<div>
    <div class="page-head">
        <div>
            <h1 class="page-title">Funcionários liberados</h1>
            <p class="page-sub">Cadastros sincronizados do servidor central — somente leitura</p>
        </div>
    </div>

    <div class="search-field mb-4">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" wire:model.live.debounce.300ms="search" class="form-control"
               placeholder="Buscar por nome, tag ou placa…">
    </div>

    <div class="data-card">
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Tag</th>
                        <th>Grupo</th>
                        <th>Portarias liberadas</th>
                        <th>Veículo externo</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $s)
                        @php
                            // Com termo de busca, reflete o vínculo casado (tag/placa);
                            // sem casamento, mantém o vínculo representativo.
                            $link = ($s->relationLoaded('links') ? $s->links->first() : null) ?? $s->link;
                            $inativo = ! $link || ! $link->active;
                        @endphp
                        <tr>
                            <td>{{ $s->name }}</td>
                            <td>
                                @if ($link?->tag_code)
                                    <span class="id-chip">{{ $link->tag_code }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ $link?->group?->name ?? '—' }}</td>
                            <td>
                                @forelse ($link?->group?->gateLinks ?? [] as $gl)
                                    <span class="gate-chip">{{ $gl->portaria?->name ?? '—' }}</span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($link?->license_plate)
                                    <span title="{{ trim(($link->brand ?? '').' '.($link->color ?? '').' '.($link->notes ?? '')) }}">
                                        <span class="id-chip">{{ $link->license_plate }}</span>{{ $link->model ? ' · '.$link->model : '' }}
                                    </span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="tag {{ $inativo ? 'tag-warn' : 'tag-ok' }}">
                                    {{ $inativo ? 'Inativo' : 'Ativo' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                                <div>Nenhum funcionário encontrado</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($staff->hasPages())
        <div class="mt-3">{{ $staff->links() }}</div>
    @endif
</div>
