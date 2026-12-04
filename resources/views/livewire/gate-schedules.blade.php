<div class="gs">
    <style>
        .gs .num { font-variant-numeric: tabular-nums; }
        .gs-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
        .gs-head h1 { margin: 0; font-size: 24px; font-weight: 700; color: #1f2937; }
        .gs-head p { margin: 4px 0 0; font-size: 14px; color: #64748b; }
        .gs-add {
            display: flex; align-items: center; gap: 8px; border: none; border-radius: 6px; padding: 10px 16px;
            font-size: 15px; font-weight: 600; color: #fff; background: var(--brand-green); cursor: pointer;
        }
        .gs-add:hover { background: #0f7a2f; }
        .gs-add i { font-size: 18px; }

        .gs-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); overflow: hidden; }
        .gs-table { width: 100%; border-collapse: collapse; }
        .gs-table th {
            background: #f8fafc; font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase;
            color: #64748b; text-align: left; padding: 12px 20px; white-space: nowrap;
        }
        .gs-table td { padding: 12px 20px; border-top: 1px solid #eef1f6; vertical-align: middle; font-size: 14px; }
        .gs-table tbody tr:hover { background: #fafbfd; }
        .gs-name { display: flex; align-items: center; gap: 12px; font-weight: 500; color: #1f2937; }
        .gs-icon { width: 34px; height: 34px; flex: none; border-radius: 50%; background: #eef2f8; color: var(--brand-primary); display: grid; place-items: center; font-size: 17px; }
        .gs-window { display: flex; align-items: center; gap: 12px; color: #475569; white-space: nowrap; }
        .gs-window span { display: flex; align-items: center; gap: 4px; }
        .gs-days { display: flex; gap: 4px; }
        .gs-day {
            width: 26px; height: 26px; border-radius: 6px; display: grid; place-items: center;
            font-size: 11px; font-weight: 600; background: #f1f5f9; color: #94a3b8;
        }
        .gs-day.on { background: var(--brand-primary-soft); color: var(--brand-primary-dark); }
        .gs-status {
            display: inline-flex; align-items: center; gap: 6px; border: none; border-radius: 999px; padding: 4px 10px;
            font-size: 12px; font-weight: 600; cursor: pointer;
        }
        .gs-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .gs-status.on { background: #dcfce7; color: #15803d; }
        .gs-status.off { background: #f1f5f9; color: #64748b; }
        .gs-actions { display: flex; justify-content: flex-end; gap: 4px; }
        .gs-btn-icon {
            width: 34px; height: 34px; border: none; border-radius: 6px; background: none; color: #64748b;
            display: grid; place-items: center; font-size: 17px; cursor: pointer;
        }
        .gs-btn-icon:hover { background: #f1f5f9; color: var(--brand-primary); }
        .gs-btn-icon.danger:hover { color: #dc2626; }
        .gs-empty { text-align: center; color: #64748b; padding: 48px 20px; }
        .gs-empty i { display: block; font-size: 32px; color: #94a3b8; margin-bottom: 8px; }

        .gs-field label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .gs-field input[type=text], .gs-field input[type=time] {
            width: 100%; border: 1px solid #d6dce5; border-radius: 6px; padding: 9px 12px; font-size: 15px; font-family: inherit;
        }
        .gs-field input:focus { outline: 2px solid var(--brand-primary); outline-offset: -1px; }
        .gs-field input.is-invalid { border-color: #dc2626; }
        .gs-error { font-size: 12px; color: #dc2626; margin-top: 4px; }
        .gs-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .gs-pick { display: flex; gap: 6px; flex-wrap: wrap; }
        .gs-pick input { position: absolute; opacity: 0; pointer-events: none; }
        .gs-pick label {
            margin: 0; min-width: 48px; padding: 7px 10px; border: 1px solid #d6dce5; border-radius: 6px; text-align: center;
            font-size: 13px; font-weight: 600; color: #475569; cursor: pointer; user-select: none;
        }
        .gs-pick input:checked + label { background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-dark); }
        .gs-pick input:focus-visible + label { outline: 2px solid var(--brand-primary); }
        .gs-switch { display: flex; align-items: center; gap: 10px; font-size: 14px; color: #1f2937; cursor: pointer; margin: 0; }
        .gs-switch input { width: 18px; height: 18px; accent-color: var(--brand-primary); }
    </style>

    @php $dias = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom']; @endphp

    @if (session('schedules_success'))
        <div class="alert alert-success" role="alert">{{ session('schedules_success') }}</div>
    @endif

    <div class="gs-head">
        <div>
            <h1>Agendamentos</h1>
            <p>Janelas em que o portão abre no início e fecha no fim</p>
        </div>
        <button type="button" class="gs-add" wire:click="create">
            <i class="ph ph-plus"></i>Adicionar agendamento
        </button>
    </div>

    <div class="gs-card">
        <div class="table-responsive">
            <table class="gs-table">
                <thead>
                    <tr>
                        <th>Agendamento</th>
                        <th style="width:20%">Janela</th>
                        <th style="width:26%">Dias</th>
                        <th style="width:12%">Status</th>
                        <th style="width:96px"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $s)
                        <tr wire:key="schedule-{{ $s->id }}">
                            <td>
                                <div class="gs-name"><span class="gs-icon"><i class="ph ph-clock"></i></span>{{ $s->name }}</div>
                            </td>
                            <td>
                                <div class="gs-window num">
                                    <span><i class="ph ph-lock-simple-open" style="color:#16a34a"></i>{{ $s->start_time->format('H:i') }}</span>
                                    <span><i class="ph ph-lock-simple" style="color:#dc2626"></i>{{ $s->end_time->format('H:i') }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="gs-days">
                                    @foreach ($dias as $iso => $abrev)
                                        <span class="gs-day {{ in_array($iso, $s->weekdays, true) ? 'on' : '' }}" title="{{ $abrev }}">{{ mb_substr($abrev, 0, 1) }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <button type="button" class="gs-status {{ $s->active ? 'on' : 'off' }}" wire:click="toggle({{ $s->id }})"
                                        title="{{ $s->active ? 'Clique para desativar' : 'Clique para ativar' }}">
                                    {{ $s->active ? 'Ativo' : 'Inativo' }}
                                </button>
                            </td>
                            <td>
                                <div class="gs-actions">
                                    <button type="button" class="gs-btn-icon" wire:click="edit({{ $s->id }})" title="Editar"><i class="ph ph-pencil-simple"></i></button>
                                    <button type="button" class="gs-btn-icon danger" wire:click="delete({{ $s->id }})"
                                            wire:confirm="Excluir o agendamento &quot;{{ $s->name }}&quot;?" title="Excluir"><i class="ph ph-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="gs-empty">
                                <i class="ph ph-clock"></i>
                                Nenhum agendamento cadastrado
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <div class="app-modal-overlay" wire:click.self="resetForm" x-data x-on:keydown.escape.window="$wire.resetForm()">
            <form class="app-modal" wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="gs-modal-title">
                <div class="app-modal-head">
                    <h2 id="gs-modal-title">{{ $editingId ? 'Editar agendamento' : 'Novo agendamento' }}</h2>
                    <button type="button" class="app-modal-close" wire:click="resetForm" title="Fechar"><i class="ph ph-x"></i></button>
                </div>

                <div class="app-modal-body">
                    <div class="gs-field">
                        <label for="gs-name">Nome</label>
                        <input type="text" id="gs-name" wire:model="name" placeholder="Entrada turno" autofocus
                               class="@error('name') is-invalid @enderror">
                        @error('name') <div class="gs-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="gs-row">
                        <div class="gs-field">
                            <label for="gs-start">Abre às</label>
                            <input type="time" id="gs-start" wire:model="start_time" class="@error('start_time') is-invalid @enderror">
                            @error('start_time') <div class="gs-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="gs-field">
                            <label for="gs-end">Fecha às</label>
                            <input type="time" id="gs-end" wire:model="end_time" class="@error('end_time') is-invalid @enderror">
                            @error('end_time') <div class="gs-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="gs-field">
                        <label>Dias</label>
                        <div class="gs-pick">
                            @foreach ($dias as $iso => $abrev)
                                <input type="checkbox" id="gs-d{{ $iso }}" value="{{ $iso }}" wire:model="weekdays">
                                <label for="gs-d{{ $iso }}">{{ $abrev }}</label>
                            @endforeach
                        </div>
                        @error('weekdays') <div class="gs-error">{{ $message }}</div> @enderror
                    </div>

                    <label class="gs-switch">
                        <input type="checkbox" wire:model="active"> Agendamento ativo
                    </label>
                </div>

                <div class="app-modal-foot">
                    <button type="button" class="app-btn-secondary" wire:click="resetForm">Cancelar</button>
                    <button type="submit" class="app-btn-primary">{{ $editingId ? 'Salvar alterações' : 'Adicionar' }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
