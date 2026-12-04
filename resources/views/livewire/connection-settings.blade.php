<div>
    @if (session('settings_success'))
        <div class="alert alert-success" role="alert">{{ session('settings_success') }}</div>
    @endif
    @if (session('settings_error'))
        <div class="alert alert-danger" role="alert">{{ session('settings_error') }}</div>
    @endif

    <div class="page-head">
        <div>
            <h1 class="page-title">Comunicação — {{ $portariaName ?? 'Portaria' }}</h1>
            <p class="page-sub">Endereços de comunicação do servidor com o Raspberry e o servidor central</p>
        </div>
    </div>

    <div class="data-card p-3">
        <div class="mb-3">
            <label class="form-label">Host do Pi (ip:porta)</label>
            <input type="text" class="form-control @error('raspberryHost') is-invalid @enderror"
                wire:model="raspberryHost" placeholder="192.168.0.100:8080">
            @error('raspberryHost')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">URL base do Servidor Central</label>
            <input type="text" class="form-control @error('centralBaseUrl') is-invalid @enderror" wire:model="centralBaseUrl"
                placeholder="https://192.168.0.100:8000">
            @error('centralBaseUrl')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Driver</label>
            <input type="text" class="form-control" value="{{ $driver }}" disabled>
        </div>

        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" wire:click="save" wire:target="save"
                wire:loading.attr="disabled">Salvar</button>
            <button type="button" class="btn btn-outline-secondary" wire:click="testConnection"
                wire:target="testConnection" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="testConnection">Testar conexão (Pi)</span>
                <span wire:loading wire:target="testConnection">Testando…</span>
            </button>
        </div>
    </div>

    <style>
        .sync-card { margin-top: 24px; padding: 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .sync-card h2 { margin: 0; font-size: 17px; font-weight: 700; }
        .sync-card p { margin: 4px 0 0; font-size: 14px; color: var(--ink-soft); }
        .sync-last { display: inline-flex; align-items: center; gap: 6px; }
        .sync-last.error { color: #dc2626; }
        .sync-intro { margin: 0; font-size: 14px; color: #475569; line-height: 1.5; }
        .sync-prune { border-radius: 8px; background: #fef3c7; padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; font-size: 14px; color: #92400e; }
        .sync-prune ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 4px; }
        .sync-prune li { display: flex; justify-content: space-between; gap: 12px; }
        .sync-prune li strong { font-variant-numeric: tabular-nums; }
        .sync-ok { border-radius: 8px; background: #dcfce7; padding: 12px 14px; font-size: 14px; color: #15803d; }
        .sync-warn { border-radius: 8px; background: #fee2e2; padding: 12px 14px; font-size: 14px; color: #b91c1c; }
    </style>

    <div class="data-card sync-card">
        <div>
            <h2>Relé do portão</h2>
            <p>
                @if ($relayEnabled)
                    <span class="sync-last" style="color:#15803d"><i class="ph ph-lightning"></i>Relé habilitado</span>
                    — tag, barreira e fechamento automático acionam o portão.
                @else
                    <span class="sync-last" style="color:#b45309"><i class="ph ph-warning"></i>Relé desativado</span>
                    — só o acionamento manual move o portão.
                    @if ($lastRelayChange && ! $lastRelayChange->enabled)
                        {{ $lastRelayChange->source === 'evento' ? 'Desativado pelo evento' : 'Desativado por' }} {{ $lastRelayChange->operator }} em {{ $lastRelayChange->created_at->format('d/m/Y H:i') }}.
                    @endif
                @endif
                @unless ($relayConfirmed)
                    <br><small>O Pico ainda não informa o estado: vale o último comando enviado daqui.</small>
                @endunless
                @if ($unconfirmedEvent)
                    <br><small style="color:#b45309"><i class="ph ph-warning"></i>Evento {{ $unconfirmedEvent->name }} em curso: o Pico não confirmou a desativação do relé.</small>
                @endif
            </p>
        </div>
        @if ($relayEnabled)
            <button type="button" class="btn btn-outline-warning" wire:click="askDisableRelay">
                <i class="ph ph-power"></i> Desativar relé
            </button>
        @else
            <button type="button" class="app-btn-primary" wire:click="setRelay(true)" wire:target="setRelay" wire:loading.attr="disabled">
                <i class="ph ph-power"></i> Habilitar relé
            </button>
        @endif
    </div>

    <div class="data-card sync-card">
        <div>
            <h2>Sincronização com o Servidor Central</h2>
            <p>
                @if ($lastSync)
                    <span class="sync-last {{ $lastSync->status === \App\Enums\SyncStatus::Error ? 'error' : '' }}">
                        Última: {{ $lastSync->started_at?->format('d/m/Y H:i') }} ·
                        {{ match ($lastSync->status) {
                            \App\Enums\SyncStatus::Success => 'concluída',
                            \App\Enums\SyncStatus::Error => 'falhou',
                            \App\Enums\SyncStatus::Running => 'em andamento',
                        } }}
                    </span>
                @else
                    Nenhuma sincronização feita ainda.
                @endif
            </p>
        </div>
        <button type="button" class="app-btn-primary" wire:click="prepareSync" wire:target="prepareSync" wire:loading.attr="disabled">
            <i class="ph ph-arrows-clockwise"></i>
            <span wire:loading.remove wire:target="prepareSync">Sincronizar</span>
            <span wire:loading wire:target="prepareSync">Consultando o servidor central…</span>
        </button>
    </div>

    @if ($confirmingRelay)
        <div class="app-modal-overlay" wire:click.self="cancelRelay" x-data x-on:keydown.escape.window="$wire.cancelRelay()">
            <div class="app-modal" style="max-width:520px" role="dialog" aria-modal="true" aria-labelledby="relay-title">
                <div class="app-modal-head">
                    <h2 id="relay-title">Desativar o relé do portão?</h2>
                    <button type="button" class="app-modal-close" wire:click="cancelRelay" title="Fechar"><i class="ph ph-x"></i></button>
                </div>

                <div class="app-modal-body">
                    <p class="sync-intro">
                        O Pico deixa de acionar o portão sozinho: tag, barreira, fechamento automático e janelas
                        agendadas param. <strong>Só o acionamento manual move o portão</strong> até alguém habilitar
                        o relé de novo.
                    </p>
                </div>

                <div class="app-modal-foot" wire:loading.class="opacity-50" wire:target="setRelay">
                    <button type="button" class="app-btn-secondary" wire:click="cancelRelay">Cancelar</button>
                    <button type="button" class="app-btn-danger" wire:click="setRelay(false)" wire:loading.attr="disabled" wire:target="setRelay">Desativar relé</button>
                </div>
            </div>
        </div>
    @endif

    @if ($syncPreview !== null)
        @php $prune = $syncPreview['prune']; @endphp
        <div class="app-modal-overlay" wire:click.self="cancelSync" x-data x-on:keydown.escape.window="$wire.cancelSync()">
            <div class="app-modal" style="max-width:600px" role="dialog" aria-modal="true" aria-labelledby="sync-title">
                <div class="app-modal-head">
                    <h2 id="sync-title">Sincronizar com o Servidor Central</h2>
                    <button type="button" class="app-modal-close" wire:click="cancelSync" title="Fechar"><i class="ph ph-x"></i></button>
                </div>

                <div class="app-modal-body">
                    <p class="sync-intro">
                        A portaria vai buscar no servidor central <strong>todos</strong> os cadastros dela (funcionários, veículos, tags,
                        grupos e horários) e atualizar a cópia local, sem depender do que já foi sincronizado antes.
                    </p>

                    @if ($syncPreview['groups'] === 0)
                        <div class="sync-warn">
                            O servidor central não devolveu nenhum grupo para esta portaria. Confira no servidor central se há grupos ativos vinculados a ela antes de continuar.
                        </div>
                    @endif

                    @if ($prune !== [])
                        <div class="sync-prune">
                            <span>Estes registros estão na portaria, mas <strong>não vieram do servidor central</strong> (foram apagados ou desvinculados lá):</span>
                            <ul>
                                @foreach ($prune as $key => $count)
                                    <li><span>{{ \App\Livewire\ConnectionSettings::MIRROR_LABELS[$key] ?? $key }}</span><strong>{{ $count }}</strong></li>
                                @endforeach
                            </ul>
                            <span>Remover esses registros da portaria? Se não remover, eles continuam valendo aqui.</span>
                        </div>
                    @else
                        <div class="sync-ok">Nada será removido: tudo o que está na portaria também veio do servidor central.</div>
                    @endif
                </div>

                <div class="app-modal-foot" wire:loading.class="opacity-50" wire:target="runSync">
                    <button type="button" class="app-btn-secondary" wire:click="cancelSync">Cancelar</button>
                    @if ($prune !== [])
                        <button type="button" class="app-btn-secondary" wire:click="runSync(false)" wire:loading.attr="disabled" wire:target="runSync">Sincronizar sem remover</button>
                        <button type="button" class="app-btn-danger" wire:click="runSync(true)" wire:loading.attr="disabled" wire:target="runSync">Sincronizar e remover</button>
                    @else
                        <button type="button" class="app-btn-primary" wire:click="runSync(false)" wire:loading.attr="disabled" wire:target="runSync">Sincronizar</button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
