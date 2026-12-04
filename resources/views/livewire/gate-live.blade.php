<section class="gp-card" wire:poll.1s data-gate-state="{{ $gate->gate ?? '' }}">
    <div class="gp-live-head">
        <div class="gp-clock" wire:ignore>
            <strong class="num" id="gp-clock">--:--:--</strong>
            <span><span id="gp-date"></span> · Horário de Brasília</span>
        </div>

        @if ($gate->online)
            <span class="gp-pill" style="color:{{ $gate->lampColor() }}">{{ $gate->gateLabel() }}</span>
        @else
            <span class="gp-pill offline" title="O Pico não respondeu. Os dados podem estar desatualizados."><i class="ph ph-plugs"></i>Pico sem resposta</span>
        @endif
    </div>

    <div class="gp-band">
        <div class="gp-title">Sensores e estado do portão</div>
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Indicador</th>
                        <th>Leitura atual</th>
                        <th>Detalhes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-medium">Controlador (Pico)</td>
                        <td>
                            <span class="tag {{ $gate->online ? 'tag-ok' : 'tag-no' }}">
                                {{ $gate->online ? 'Online' : 'Offline' }}
                            </span>
                        </td>
                        <td class="muted">{{ $gate->online ? 'Respondendo normalmente' : 'Sem resposta nas últimas leituras' }}</td>
                    </tr>
                    @foreach ($gate->sensors() as $s)
                        <tr>
                            <td class="fw-medium">
                                <i class="ph {{ $s['icon'] }} me-1" style="color:{{ $s['fg'] }}"></i>
                                {{ $s['name'] }}
                            </td>
                            <td>
                                <span class="tag no-dot" style="background:{{ $s['bg'] }};color:{{ $s['fg'] }}">
                                    {{ $s['value'] }}
                                </span>
                            </td>
                            <td class="muted">
                                @if ($s['name'] === 'Sensor de barreira' && $gate->blocked())
                                    Obstrução detectada na passagem
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td class="fw-medium">
                            <i class="ph ph-hourglass-medium me-1" style="color:{{ $gate->maxOpenColor() }}"></i>
                            Tempo máximo aberto
                        </td>
                        <td class="num fw-semibold" style="color:{{ $gate->maxOpenColor() }}">
                            {{ $gate->maxOpenLabel() }}
                        </td>
                        <td class="muted">
                            {{ $gate->maxOpenCounting() ? 'Contagem em andamento' : 'Portão não está em contagem' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="gp-band">
        <div class="gp-cycle-head" style="color:{{ $gate->cycleColor() }}">
            <div>
                <div class="gp-title">Fechamento automático</div>
                <div class="stage">{{ $gate->cycleLabel() }}</div>
            </div>
            <div class="big num">{{ $gate->cycleRemaining() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table brand-table align-middle">
                <thead>
                    <tr>
                        <th>Etapa</th>
                        <th>Limite</th>
                        <th>Situação</th>
                        <th>Tempo / Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($gate->steps() as $st)
                        <tr>
                            <td class="fw-medium">{{ $st['label'] }}</td>
                            <td class="num muted">{{ $st['limit'] }}</td>
                            <td>
                                @php
                                    [$badgeClass, $badgeText] = match ($st['state']) {
                                        'active' => ['tag-info', 'Em andamento'],
                                        'done' => ['tag-ok', 'Concluído'],
                                        'obstacle' => ['tag-no', 'Obstáculo'],
                                        default => ['tag-muted', 'Aguardando'],
                                    };
                                @endphp
                                <span class="tag {{ $badgeClass }}">{{ $badgeText }}</span>
                            </td>
                            <td class="num muted">{{ $st['note'] !== '' ? $st['note'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
