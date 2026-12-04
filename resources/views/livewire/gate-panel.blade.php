<div wire:poll.15s class="gp">
    <style>
        .gp { --gp-line: #eef1f6; --gp-soft: #f8fafc; --gp-muted: #64748b; --gp-off: #94a3b8; }
        .gp .num { font-variant-numeric: tabular-nums; }
        .gp-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
        .gp-head h1 { margin: 0; font-size: 24px; font-weight: 700; color: #1e293b; }
        .gp-open {
            display: flex; align-items: center; gap: 8px; border: none; border-radius: 6px; padding: 10px 16px;
            font-size: 15px; font-weight: 600; color: #fff; background: var(--brand-green); cursor: pointer;
        }
        .gp-open:hover { background: #15803d; }
        .gp-open:disabled { opacity: .45; cursor: not-allowed; }
        .gp-open i { font-size: 18px; }

        .gp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 24px; align-items: start; }
        .gp-col { grid-column: span 2; min-width: 0; display: flex; flex-direction: column; gap: 24px; }
        @media (max-width: 1100px) { .gp-col { grid-column: 1 / -1; } }
        .gp-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); overflow: hidden; }
        .gp-title { font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--gp-muted); }

        /* Agendamentos */
        .gp-sched { padding: 10px 12px; display: flex; align-items: center; gap: 10px; }
        .gp-arrow {
            width: 32px; height: 32px; flex: none; border: 1px solid #d6dce5; border-radius: 50%; background: #fff;
            color: var(--brand-primary); display: grid; place-items: center; font-size: 15px; cursor: pointer;
        }
        .gp-arrow:hover { background: var(--brand-primary-soft); }
        .gp-track { flex: 1; min-width: 0; display: flex; gap: 10px; overflow-x: auto; scrollbar-width: none; scroll-behavior: smooth; }
        .gp-track::-webkit-scrollbar { display: none; }
        .gp-slot {
            flex: 1 0 200px; border-radius: 8px; padding: 8px 12px; display: flex; align-items: center; gap: 12px;
            background: var(--gp-soft); border: 1.5px solid #e2e8f0; --fg: var(--brand-primary);
        }
        .gp-slot.live { background: #dcfce7; border-color: #16a34a; --fg: #15803d; }
        .gp-slot.done { border-color: var(--gp-soft); --fg: var(--gp-off); }
        .gp-slot-name { font-weight: 600; font-size: 13px; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gp-slot-times { display: flex; align-items: center; gap: 10px; font-size: 12px; color: var(--gp-muted); margin-top: 2px; }
        .gp-slot-times span { display: flex; align-items: center; gap: 4px; }
        .gp-slot-timer { text-align: right; color: var(--fg); white-space: nowrap; }
        .gp-slot-timer small { display: block; font-size: 11px; font-weight: 500; }
        .gp-slot-timer strong { display: block; font-size: 16px; font-weight: 700; line-height: 1.2; }
        .gp-sched-empty { flex: 1; color: var(--gp-muted); font-size: 13px; padding: 8px 4px; }

        /* Cabeçalho do estado em tempo real */
        .gp-live-head {
            background: var(--gp-soft); padding: 20px 24px;
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
        }
        .gp-clock { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; }
        .gp-clock strong { font-size: 32px; font-weight: 700; color: var(--brand-primary); line-height: 1; letter-spacing: -.01em; }
        .gp-clock span { font-size: 13px; color: var(--gp-muted); }
        .gp-pill {
            display: inline-flex; align-items: center; gap: 6px; background: #fff; border-radius: 999px;
            padding: 5px 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); font-size: 13px; font-weight: 600;
        }
        .gp-pill::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .gp-pill.offline { color: #dc2626; background: #fee2e2; box-shadow: none; }
        .gp-pill.offline::before { display: none; }

        /* Faixas de tabelas */
        .gp-band { border-top: 1px solid var(--gp-line); padding: 20px 24px; display: flex; flex-direction: column; gap: 12px; }
        @media (max-width: 575px) { .gp-band, .gp-live-head { padding: 16px; } }
        .gp-cycle-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .gp-cycle-head .stage { font-size: 17px; font-weight: 700; margin-top: 4px; }
        .gp-cycle-head .big { font-size: 28px; font-weight: 700; line-height: 1; }

        /* Últimos acessos */
        .gp-recent { display: flex; flex-direction: column; min-width: 0; max-height: 560px; position: sticky; top: 24px; overflow: hidden; }
        .gp-recent-head { padding: 18px 20px 12px; display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
        .gp-recent-head h2 { margin: 0; font-size: 17px; font-weight: 700; }
        .gp-recent-head a { font-size: 13px; font-weight: 600; text-decoration: none; }
        .gp-recent-list { overflow-y: auto; flex: 1; border-top: 1px solid var(--gp-line); }
        .gp-row { display: flex; align-items: center; gap: 12px; padding: 10px 20px; border-bottom: 1px solid var(--gp-line); }
        .gp-row:hover { background: #fafbfd; }
        .gp-row-icon { width: 30px; height: 30px; flex: none; border-radius: 50%; background: #eff6ff; color: var(--brand-primary); display: grid; place-items: center; font-size: 15px; }
        .gp-row-text { flex: 1; min-width: 0; }
        .gp-row-text div { font-weight: 500; font-size: 14px; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .gp-row-text small { display: block; font-size: 12px; color: var(--gp-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .gp-row-time { font-size: 13px; color: #475569; }
        .gp-result { width: 24px; height: 24px; flex: none; border-radius: 50%; display: grid; place-items: center; font-size: 14px; }
        .gp-result.ok { background: #dcfce7; color: #15803d; }
        .gp-result.no { background: #fee2e2; color: #dc2626; }
        .gp-recent-empty { color: var(--gp-muted); font-size: 14px; text-align: center; padding: 40px 20px; }
    </style>

    @if (session('gate_success'))
        <div class="alert alert-success" role="alert">{{ session('gate_success') }}</div>
    @endif
    @if (session('gate_error'))
        <div class="alert alert-danger" role="alert">{{ session('gate_error') }}</div>
    @endif

    <div class="gp-head">
        <h1>Portaria</h1>
        <button type="button" class="gp-open" wire:click="openGate" wire:target="openGate" wire:loading.attr="disabled">
            <i class="ph ph-lock-simple-open"></i>
            <span wire:loading.remove wire:target="openGate">Abrir portão</span>
            <span wire:loading wire:target="openGate">Abrindo…</span>
        </button>
    </div>

    <div class="gp-grid">
        <div class="gp-col">
            {{-- Agendamentos do dia: estado e contagem calculados no navegador, a cada segundo. --}}
            <section class="gp-card gp-sched" wire:ignore>
                <button type="button" class="gp-arrow" data-sched-scroll="-1" title="Anteriores"><i class="ph ph-caret-left"></i></button>
                <div class="gp-track" id="gp-track">
                    @forelse ($schedules as $s)
                        <div class="gp-slot" data-open="{{ $s['open'] }}" data-close="{{ $s['close'] }}">
                            <div style="flex:1;min-width:0">
                                <div class="gp-slot-name">{{ $s['name'] }}</div>
                                <div class="gp-slot-times num">
                                    <span><i class="ph ph-lock-simple-open" style="color:#16a34a"></i>{{ $s['open'] }}</span>
                                    <span><i class="ph ph-lock-simple" style="color:#dc2626"></i>{{ $s['close'] }}</span>
                                </div>
                            </div>
                            <div class="gp-slot-timer">
                                <small data-label>Agendado</small>
                                <strong class="num" data-timer></strong>
                            </div>
                        </div>
                    @empty
                        <div class="gp-sched-empty">Nenhum agendamento para hoje.</div>
                    @endforelse
                </div>
                <button type="button" class="gp-arrow" data-sched-scroll="1" title="Próximos"><i class="ph ph-caret-right"></i></button>
            </section>

            <livewire:gate-live />
        </div>

        <aside class="gp-card gp-recent">
            <div class="gp-recent-head">
                <h2>Acessos</h2>
                <a href="{{ route('dashboard') }}">Ver todos</a>
            </div>
            <div class="gp-recent-list">
                @forelse ($recent as $r)
                    <div class="gp-row">
                        <span class="gp-row-icon"><i class="ph {{ $r['icon'] }}"></i></span>
                        <div class="gp-row-text">
                            <div>{{ $r['name'] }}</div>
                            @if ($r['sub'] !== '')
                                <small>{{ $r['sub'] }}</small>
                            @endif
                        </div>
                        <span class="gp-row-time num">{{ $r['time'] }}</span>
                        @if ($r['allowed'])
                            <span class="gp-result ok" title="Liberado"><i class="ph ph-check"></i></span>
                        @else
                            <span class="gp-result no" title="Negado"><i class="ph ph-x"></i></span>
                        @endif
                    </div>
                @empty
                    <div class="gp-recent-empty">Nenhum acesso registrado ainda</div>
                @endforelse
            </div>
        </aside>
    </div>

    @script
    <script>
        const TZ = 'America/Sao_Paulo';
        const pad = n => String(n).padStart(2, '0');
        const toMin = s => { const [h, m] = s.split(':').map(Number); return h * 60 + m; };
        const countdown = x => {
            x = Math.max(0, Math.floor(x));
            const h = Math.floor(x / 3600), m = Math.floor(x % 3600 / 60);
            return h ? `${h}h ${pad(m)}min` : `${pad(m)}:${pad(x % 60)}`;
        };

        const tick = () => {
            const now = new Date();
            const clock = document.getElementById('gp-clock');
            if (!clock) return clearInterval(timer);
            clock.textContent = now.toLocaleTimeString('pt-BR', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit' });
            document.getElementById('gp-date').textContent =
                now.toLocaleDateString('pt-BR', { timeZone: TZ, weekday: 'long', day: '2-digit', month: 'long' });

            const [hh, mm, ss] = now.toLocaleTimeString('pt-BR', { timeZone: TZ, hour12: false }).split(':').map(Number);
            const nowS = hh * 3600 + mm * 60 + ss;
            document.querySelectorAll('.gp-slot').forEach(el => {
                const a = toMin(el.dataset.open) * 60, b = toMin(el.dataset.close) * 60;
                const st = nowS >= b ? 'done' : nowS >= a ? 'live' : 'next';
                el.classList.toggle('live', st === 'live');
                el.classList.toggle('done', st === 'done');
                el.querySelector('[data-label]').textContent = { done: 'Concluído', live: 'Fecha em', next: 'Abre em' }[st];
                el.querySelector('[data-timer]').textContent = st === 'live' ? countdown(b - nowS) : st === 'next' ? countdown(a - nowS) : '';
            });
        };
        const timer = setInterval(tick, 1000);
        tick();

        document.querySelectorAll('[data-sched-scroll]').forEach(btn => btn.addEventListener('click', () => {
            const track = document.getElementById('gp-track');
            track.scrollBy({ left: Number(btn.dataset.schedScroll) * track.clientWidth * 0.8, behavior: 'smooth' });
        }));
    </script>
    @endscript
</div>
