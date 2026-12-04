<div>
    @if (session('gate_success'))
        <div class="alert alert-success" role="alert">{{ session('gate_success') }}</div>
    @endif
    @if (session('gate_error'))
        <div class="alert alert-danger" role="alert">{{ session('gate_error') }}</div>
    @endif

    <div class="page-head">
        <div>
            <h1 class="page-title">Acessos recentes</h1>
            <p class="page-sub">Leituras e decisões registradas na portaria</p>
        </div>
        <button type="button" class="btn btn-success" wire:click="openGate" wire:target="openGate" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="openGate">Abrir portão</span>
            <span wire:loading wire:target="openGate">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Abrindo…
            </span>
        </button>
    </div>

    <div class="data-card">
        <div class="access-filters">
            <div class="search-field flex-grow-1">
                <i class="ph ph-magnifying-glass"></i>
                <input type="search" class="form-control" placeholder="Pesquisar nome, placa ou tag"
                       wire:model.live.debounce.300ms="search" aria-label="Pesquisar nome, placa ou tag">
            </div>
            <x-date-filter wire:model="date" :marked="$markedDays" />
            @if ($search !== '' || $date !== '')
                <button type="button" class="btn btn-outline-primary" wire:click="clearFilters">Limpar</button>
            @endif
            <span class="access-count num">{{ $records->total() }} {{ $records->total() === 1 ? 'acesso' : 'acessos' }}</span>
        </div>
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Identificação</th>
                        <th style="width:26%">Tag</th>
                        <th style="width:20%">Horário</th>
                        <th style="width:14%">Resultado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        @php [$icon, $name, $sub] = $record->identification(); @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="access-avatar"><i class="ph {{ $icon }}"></i></span>
                                    <div style="min-width:0">
                                        <div class="fw-medium">{{ $name }}</div>
                                        @if ($sub !== '' && $sub !== $record->tag_code)
                                            <div class="small muted">{{ $sub }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($record->tag_code)
                                    <span class="id-chip text-break">{{ $record->tag_code }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="num muted">{{ $record->decided_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                @php $allowed = $record->decision === \App\Enums\AccessDecision::Allowed; @endphp
                                <span class="tag {{ $allowed ? 'tag-ok' : 'tag-no' }}">
                                    {{ $record->decision?->label() ?? '—' }}
                                </span>
                                @if (! $allowed && $record->denyReasonLabel() !== null)
                                    <div class="small muted mt-1">{{ $record->denyReasonLabel() }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3 8 4-16 3 8h4"/></svg>
                                <div>{{ $search !== '' || $date !== '' ? 'Nenhum acesso encontrado' : 'Nenhum acesso registrado ainda' }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($records->hasPages())
        <div class="mt-3">{{ $records->links() }}</div>
    @endif
</div>
