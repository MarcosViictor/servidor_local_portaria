@props([
    // Dias (Y-m-d) que ganham o ponto de "teve registro" no calendário.
    'marked' => [],
    'placeholder' => 'Qualquer data',
])

{{-- Seletor de data em pt-BR ligado a um wire:model (valor Y-m-d ou ''). --}}
<div class="date-filter" x-data="sbDateFilter(@entangle($attributes->wire('model')).live, @js(array_values($marked)))"
     x-on:keydown.escape.window="close()" x-on:click.outside="close()">
    <button type="button" class="date-filter-trigger" :class="{ 'has-value': value, 'is-open': open }"
            x-on:click="toggle()" aria-haspopup="dialog" :aria-expanded="open">
        <i class="ph ph-calendar-blank"></i>
        <span x-text="value ? label(value) : @js($placeholder)">{{ $placeholder }}</span>
    </button>
    <button type="button" class="date-filter-clear" x-show="value" x-cloak x-on:click="pick('')" title="Limpar data">
        <i class="ph ph-x"></i>
    </button>

    <div class="date-filter-pop" x-show="open" x-cloak x-transition.opacity.duration.120ms role="dialog" aria-label="Escolher data">
        <div class="date-filter-quick">
            <button type="button" x-on:click="pick(today)" :class="{ active: value === today }">Hoje</button>
            <button type="button" x-on:click="pick(shift(today, -1))" :class="{ active: value === shift(today, -1) }">Ontem</button>
        </div>

        <div class="date-filter-head">
            <button type="button" class="date-filter-nav" x-on:click="move(-1)" title="Mês anterior"><i class="ph ph-caret-left"></i></button>
            <strong x-text="monthLabel()"></strong>
            <button type="button" class="date-filter-nav" x-on:click="move(1)" :disabled="!canGoNext()" title="Próximo mês"><i class="ph ph-caret-right"></i></button>
        </div>

        <div class="date-filter-grid" role="grid" x-on:keydown="keys($event)">
            <template x-for="w in ['D', 'S', 'T', 'Q', 'Q', 'S', 'S']">
                <span class="date-filter-wd" x-text="w" aria-hidden="true"></span>
            </template>
            <template x-for="c in cells()" :key="c.iso">
                <button type="button" class="date-filter-day" :data-iso="c.iso"
                        :class="{ out: !c.inMonth, today: c.iso === today, selected: c.iso === value, marked: marked.has(c.iso) }"
                        :disabled="c.iso > today" :tabindex="c.iso === focusIso ? 0 : -1"
                        :aria-label="label(c.iso) + (marked.has(c.iso) ? ', com acessos' : '')"
                        :aria-pressed="c.iso === value" x-on:click="pick(c.iso)" x-text="c.day"></button>
            </template>
        </div>

        <div class="date-filter-legend"><span class="dot"></span>Dia com acessos registrados</div>
    </div>
</div>

@once
    <script>
        // Datas como 'Y-m-d' e calculadas em UTC para não escorregar um dia com o fuso.
        window.sbDateFilter = function (value, marked) {
            const iso = d => d.toISOString().slice(0, 10);
            const parse = s => new Date(s + 'T00:00:00Z');
            const today = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' });

            return {
                // O entangle só vira valor depois que o Alpine monta o x-data: leia em init().
                value, open: false, today, marked: new Set(marked), cursor: today.slice(0, 7) + '-01', focusIso: today,

                init() { this.focusIso = this.value || today; this.cursor = this.focusIso.slice(0, 7) + '-01'; },

                shift(s, days) { const d = parse(s); d.setUTCDate(d.getUTCDate() + days); return iso(d); },
                label(s) {
                    return parse(s).toLocaleDateString('pt-BR', { timeZone: 'UTC', weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' })
                        .replace(/\./g, '');
                },
                monthLabel() {
                    const t = parse(this.cursor).toLocaleDateString('pt-BR', { timeZone: 'UTC', month: 'long', year: 'numeric' });
                    return t.charAt(0).toUpperCase() + t.slice(1);
                },
                cells() {
                    const first = parse(this.cursor), month = first.getUTCMonth();
                    const start = this.shift(this.cursor, -first.getUTCDay());
                    return Array.from({ length: 42 }, (_, i) => {
                        const s = this.shift(start, i);
                        return { iso: s, day: Number(s.slice(8)), inMonth: parse(s).getUTCMonth() === month };
                    });
                },
                canGoNext() { return this.cursor < today.slice(0, 7) + '-01'; },
                move(n) {
                    const d = parse(this.cursor); d.setUTCMonth(d.getUTCMonth() + n);
                    this.cursor = iso(d);
                },
                toggle() { this.open ? this.close() : this.show(); },
                show() {
                    this.focusIso = this.value || today;
                    this.cursor = this.focusIso.slice(0, 7) + '-01';
                    this.open = true;
                    this.$nextTick(() => this.focusDay());
                },
                close() { this.open = false; },
                pick(s) { this.value = s; this.close(); },
                focusDay() { this.$root.querySelector(`[data-iso="${this.focusIso}"]`)?.focus(); },
                keys(e) {
                    const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
                    if (!step) return;
                    e.preventDefault();
                    const next = this.shift(this.focusIso, step);
                    if (next > today) return;
                    this.focusIso = next;
                    this.cursor = next.slice(0, 7) + '-01';
                    this.$nextTick(() => this.focusDay());
                },
            };
        };
    </script>
@endonce
