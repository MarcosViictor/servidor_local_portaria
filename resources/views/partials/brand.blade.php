{{-- Identidade visual neutra e estilos de UI do Servidor Local de Portaria. --}}
<style>
    :root {
        --brand-primary: #2563eb;
        --brand-primary-dark: #1d4ed8;
        --brand-primary-soft: #eff6ff;
        --brand-amber: #d97706;
        --brand-green: #16a34a;

        --ink: #1e293b;
        --ink-soft: #64748b;
        --line: #e2e8f0;
        --surface: #ffffff;
        --page: #f1f5f9;

        /* Tokens do Bootstrap */
        --bs-primary: #2563eb;
        --bs-primary-rgb: 37, 99, 235;
        --bs-success: #16a34a;
        --bs-success-rgb: 22, 163, 74;
        --bs-warning: #d97706;
        --bs-warning-rgb: 217, 119, 6;
        --bs-body-color: #1e293b;
        --bs-link-color: #2563eb;
        --bs-link-color-rgb: 37, 99, 235;
        --bs-link-hover-color: #1d4ed8;
        --bs-border-color: #e2e8f0;
    }

    body.bg-light { background: var(--page) !important; }

    /* ---------- Botões ---------- */
    .btn { --bs-btn-font-weight: 600; }
    .btn-primary {
        --bs-btn-bg: #2563eb; --bs-btn-border-color: #2563eb;
        --bs-btn-hover-bg: #1d4ed8; --bs-btn-hover-border-color: #1d4ed8;
        --bs-btn-active-bg: #1e40af; --bs-btn-active-border-color: #1e40af;
        --bs-btn-disabled-bg: #2563eb; --bs-btn-disabled-border-color: #2563eb;
    }
    .btn-success {
        --bs-btn-bg: #16a34a; --bs-btn-border-color: #16a34a;
        --bs-btn-hover-bg: #15803d; --bs-btn-hover-border-color: #15803d;
        --bs-btn-active-bg: #166534; --bs-btn-active-border-color: #166534;
        --bs-btn-disabled-bg: #16a34a; --bs-btn-disabled-border-color: #16a34a;
    }
    .btn-outline-primary {
        --bs-btn-color: #2563eb; --bs-btn-border-color: #bfdbfe;
        --bs-btn-hover-bg: #2563eb; --bs-btn-hover-border-color: #2563eb;
        --bs-btn-active-bg: #1d4ed8; --bs-btn-active-border-color: #1d4ed8;
    }

    /* ---------- Shell: menu lateral + conteúdo ---------- */
    body { font-family: Inter, system-ui, sans-serif; color: var(--ink); }
    .app-shell { height: 100vh; display: flex; background: var(--page); overflow: hidden; }
    .app-content { flex: 1; min-width: 0; height: 100vh; overflow-y: auto; }
    .app-main { padding: 24px 32px 64px; }
    @media (max-width: 575px) { .app-main { padding: 20px 16px 48px; } }

    .app-nav {
        width: 232px; flex: none; height: 100vh; background: var(--surface);
        box-shadow: 1px 0 3px rgba(15, 23, 42, .06);
        display: flex; flex-direction: column; gap: 6px; padding: 16px 12px;
        transition: width .2s; overflow: hidden; z-index: 5;
    }
    .app-nav-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 2px 4px 18px; }
    .app-nav-logo {
        display: inline-flex; align-items: center; gap: 10px; flex: none;
        text-decoration: none; color: var(--ink); font-weight: 700; font-size: 16px; white-space: nowrap;
    }
    .app-nav-logo-icon {
        width: 36px; height: 36px; flex: none; border-radius: 10px;
        background: var(--brand-primary); color: #fff;
        display: grid; place-items: center; font-size: 20px;
    }
    .app-nav-btn {
        width: 34px; height: 34px; flex: none; border: none; border-radius: 6px; background: none;
        color: var(--ink-soft); font-size: 19px; display: grid; place-items: center; cursor: pointer;
    }
    .app-nav-btn:hover { background: #f1f5f9; color: var(--brand-primary); }
    .app-nav-items { display: flex; flex-direction: column; gap: 4px; flex: 1; }
    .app-nav-link {
        display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: 8px;
        color: #475569; font-weight: 500; font-size: 15px; text-decoration: none; white-space: nowrap;
    }
    .app-nav-link i { font-size: 20px; flex: none; }
    .app-nav-link:hover { background: #f1f5f9; color: #475569; }
    .app-nav-link.active { background: var(--brand-primary-soft); color: var(--brand-primary-dark); font-weight: 600; }
    .app-nav-user { display: flex; align-items: center; gap: 10px; padding: 10px 4px 0; border-top: 1px solid var(--page); margin: 0; }
    .app-nav-avatar {
        width: 34px; height: 34px; flex: none; border-radius: 50%; background: #eff6ff;
        color: var(--brand-primary); display: grid; place-items: center; font-size: 17px;
    }
    .app-nav-name { flex: 1; min-width: 0; font-size: 14px; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .app-nav-logout { font-size: 18px; }
    .app-nav-logout:hover { color: #dc2626; }

    /* Recolhido: só ícones (72px). Em telas pequenas fica sempre recolhido. */
    .nav-collapsed .app-nav { width: 72px; }
    .nav-collapsed .app-nav .nav-full { display: none; }
    .nav-collapsed .app-nav-top, .nav-collapsed .app-nav-user { flex-direction: column; }
    .nav-collapsed .app-nav-link { justify-content: center; }
    @media (max-width: 767px) {
        .app-nav { width: 72px; }
        .app-nav .nav-full { display: none; }
        .app-nav-top, .app-nav-user { flex-direction: column; }
        .app-nav-link { justify-content: center; }
        #nav-toggle { display: none; }
    }

    /* ---------- Cabeçalho de página ---------- */
    .page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
    .page-title { font-size: 1.5rem; font-weight: 700; letter-spacing: -.01em; margin: 0; color: var(--ink); }
    .page-sub { margin: .25rem 0 0; color: var(--ink-soft); font-size: .95rem; }

    /* ---------- Card de dados + tabela ---------- */
    .data-card {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 16px;
        box-shadow: 0 1px 2px rgba(20, 40, 70, .04), 0 12px 28px rgba(20, 40, 70, .06);
        overflow: hidden;
    }
    .brand-table { margin: 0; color: var(--ink); border-color: var(--line); }
    .brand-table thead th {
        background: #f8fafc; color: var(--ink-soft);
        font-size: .72rem; letter-spacing: .06em; text-transform: uppercase; font-weight: 700;
        border-bottom: 1px solid var(--line); padding: .85rem 1.15rem; white-space: nowrap;
    }
    .brand-table tbody td {
        padding: .9rem 1.15rem; border-top: 1px solid #f1f5f9;
        vertical-align: middle; font-size: .93rem;
    }
    .brand-table tbody tr:first-child td { border-top: 0; }
    .brand-table tbody tr { transition: background .12s; }
    .brand-table tbody tr:hover { background: #f8fafc; }
    .brand-table .empty { text-align: center; color: var(--ink-soft); padding: 3rem 1rem; }
    .brand-table .empty svg { width: 34px; height: 34px; opacity: .5; margin-bottom: .5rem; }

    /* ---------- Chips / tags ---------- */
    .id-chip {
        display: inline-block; padding: .2rem .5rem; border-radius: 7px;
        background: #f1f5f9; color: #334155;
        font-family: ui-monospace, "SF Mono", Menlo, monospace; font-size: .82rem; font-weight: 600;
    }
    .muted { color: var(--ink-soft); }
    .access-avatar {
        width: 34px; height: 34px; flex: none; border-radius: 50%; background: #eff6ff;
        color: var(--brand-primary); display: grid; place-items: center; font-size: 17px;
    }
    .num { font-variant-numeric: tabular-nums; }

    .tag {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .25rem .65rem; border-radius: 999px;
        font-size: .78rem; font-weight: 600; line-height: 1.4; white-space: nowrap;
    }
    .tag::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .tag.no-dot::before { display: none; }
    .tag-ok   { color: #15803d; background: rgba(22, 163, 74, .12); }
    .tag-no   { color: #dc2626; background: rgba(220, 38, 38, .12); }
    .tag-warn { color: #b45309; background: rgba(217, 119, 6, .16); }
    .tag-info { color: #1d4ed8; background: rgba(37, 99, 235, .12); }
    .tag-muted{ color: #475569; background: #eef1f5; }

    .gate-chip {
        display: inline-block; margin: .1rem .25rem .1rem 0; padding: .18rem .55rem;
        border-radius: 999px; background: rgba(37, 99, 235, .1); color: var(--brand-primary);
        font-size: .78rem; font-weight: 600;
    }

    /* ---------- Busca ---------- */
    .search-field { position: relative; max-width: 440px; }
    .search-field svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: #94a3b8; pointer-events: none; }
    .search-field input.form-control {
        padding: .62rem .9rem .62rem 2.6rem; border-radius: 11px; border-color: var(--line);
        background: var(--surface); font-size: .95rem;
    }
    .search-field input.form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .12); }

    /* ---------- Filtros da lista de acessos ---------- */
    .access-filters { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 16px 20px; border-bottom: 1px solid var(--line); }
    .access-filters .search-field { min-width: 220px; }
    .search-field i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 18px; color: #94a3b8; pointer-events: none; }
    .access-count { margin-left: auto; font-size: 13px; color: var(--ink-soft); white-space: nowrap; }

    /* ---------- Modal e botões ---------- */
    .app-modal-overlay {
        position: fixed; inset: 0; z-index: 50; background: rgba(15, 23, 42, .35);
        display: grid; place-items: center; padding: 16px;
    }
    .app-modal { width: 100%; max-width: 480px; background: #fff; border-radius: 12px; box-shadow: 0 12px 32px rgba(15, 23, 42, .18); }
    .app-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px 6px; }
    .app-modal-head h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .app-modal-body { padding: 12px 20px 4px; display: flex; flex-direction: column; gap: 16px; }
    .app-modal-foot { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; padding: 16px 20px 20px; }
    .app-modal-close {
        width: 34px; height: 34px; flex: none; border: none; border-radius: 6px; background: none; color: #64748b;
        display: grid; place-items: center; font-size: 17px; cursor: pointer;
    }
    .app-modal-close:hover { background: #f1f5f9; color: var(--brand-primary); }
    .app-btn-primary, .app-btn-secondary, .app-btn-danger {
        display: inline-flex; align-items: center; gap: 8px; border-radius: 6px; padding: 9px 16px;
        font-size: 15px; font-weight: 600; cursor: pointer; border: 1px solid transparent;
    }
    .app-btn-primary { background: var(--brand-primary); color: #fff; }
    .app-btn-primary:hover { background: var(--brand-primary-dark); }
    .app-btn-secondary { border-color: #d6dce5; background: #fff; color: #475569; }
    .app-btn-secondary:hover { background: #f1f5f9; }
    .app-btn-danger { background: #dc2626; color: #fff; }
    .app-btn-danger:hover { background: #b91c1c; }
    .app-btn-primary:disabled, .app-btn-secondary:disabled, .app-btn-danger:disabled { opacity: .55; cursor: not-allowed; }

    /* ---------- Seletor de data (x-date-filter) ---------- */
    [x-cloak] { display: none !important; }
    .date-filter { position: relative; display: inline-flex; align-items: center; }
    .date-filter-trigger {
        display: inline-flex; align-items: center; gap: 8px; min-width: 196px; height: 44px; padding: 0 40px 0 14px;
        border: 1px solid var(--line); border-radius: 11px; background: var(--surface);
        color: var(--ink-soft); font-size: .95rem; text-align: left; cursor: pointer; white-space: nowrap;
        transition: border-color .12s, box-shadow .12s;
    }
    .date-filter-trigger i { font-size: 18px; color: #94a3b8; }
    .date-filter-trigger:hover { border-color: #cbd5e1; }
    .date-filter-trigger.is-open, .date-filter-trigger:focus-visible { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 .2rem rgba(37, 99, 235, .12); }
    .date-filter-trigger.has-value { color: var(--brand-primary-dark); font-weight: 600; background: var(--brand-primary-soft); border-color: transparent; }
    .date-filter-trigger.has-value i { color: var(--brand-primary); }
    .date-filter-clear {
        position: absolute; right: 8px; width: 28px; height: 28px; border: none; border-radius: 6px; background: none;
        color: var(--brand-primary); display: grid; place-items: center; font-size: 14px; cursor: pointer;
    }
    .date-filter-clear:hover { background: rgba(37, 99, 235, .12); }

    .date-filter-pop {
        position: absolute; top: calc(100% + 8px); left: 0; z-index: 30; width: 296px; padding: 12px;
        background: var(--surface); border-radius: 12px; box-shadow: 0 12px 32px rgba(15, 23, 42, .16), 0 0 0 1px rgba(15, 23, 42, .04);
    }
    @media (max-width: 575px) {
        .date-filter { flex: 1 1 100%; }
        .date-filter-trigger { width: 100%; }
        .date-filter-pop { width: 100%; max-width: 296px; }
    }
    .date-filter-quick { display: flex; gap: 6px; padding-bottom: 10px; margin-bottom: 8px; border-bottom: 1px solid var(--line); }
    .date-filter-quick button {
        flex: 1; height: 32px; border: 1px solid #d6dce5; border-radius: 6px; background: #fff;
        color: #475569; font-size: 13px; font-weight: 600; cursor: pointer;
    }
    .date-filter-quick button:hover { background: #f1f5f9; }
    .date-filter-quick button.active { background: var(--brand-primary); border-color: var(--brand-primary); color: #fff; }
    .date-filter-head { display: flex; align-items: center; justify-content: space-between; padding: 2px 0 8px; }
    .date-filter-head strong { font-size: 14px; font-weight: 700; color: var(--ink); }
    .date-filter-nav {
        width: 30px; height: 30px; border: none; border-radius: 50%; background: none; color: var(--brand-primary);
        display: grid; place-items: center; font-size: 15px; cursor: pointer;
    }
    .date-filter-nav:hover:not(:disabled) { background: var(--brand-primary-soft); }
    .date-filter-nav:disabled { color: #cbd5e1; cursor: default; }
    .date-filter-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; }
    .date-filter-wd { height: 26px; display: grid; place-items: center; font-size: 11px; font-weight: 600; color: #94a3b8; }
    .date-filter-day {
        position: relative; height: 36px; border: none; border-radius: 8px; background: none;
        color: var(--ink); font-size: 13px; font-weight: 500; font-variant-numeric: tabular-nums; cursor: pointer;
    }
    .date-filter-day:hover:not(:disabled) { background: #f1f5f9; }
    .date-filter-day:focus-visible { outline: 2px solid var(--brand-primary); outline-offset: 1px; }
    .date-filter-day.out { color: #b6c0cd; }
    .date-filter-day.today { background: var(--brand-primary-soft); color: var(--brand-primary); font-weight: 700; }
    .date-filter-day.marked::after {
        content: ""; position: absolute; left: 50%; bottom: 5px; width: 4px; height: 4px; margin-left: -2px;
        border-radius: 50%; background: var(--brand-green);
    }
    .date-filter-day.selected { background: var(--brand-primary); color: #fff; }
    .date-filter-day.selected:hover { background: var(--brand-primary-dark); }
    .date-filter-day.selected.marked::after { background: #fff; }
    .date-filter-day:disabled { color: #d5dbe3; cursor: default; }
    .date-filter-legend { display: flex; align-items: center; gap: 6px; padding: 10px 2px 0; font-size: 12px; color: var(--ink-soft); }
    .date-filter-legend .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--brand-green); }
    @media (prefers-reduced-motion: reduce) { .date-filter-trigger { transition: none; } }

    /* ---------- Paginação ---------- */
    .pagination {
        --bs-pagination-color: #2563eb; --bs-pagination-hover-color: #1d4ed8;
        --bs-pagination-active-bg: #2563eb; --bs-pagination-active-border-color: #2563eb;
        --bs-pagination-border-color: var(--line); --bs-pagination-border-radius: 9px;
    }

    /* ---------- Login ---------- */
    .brand-login-badge {
        width: 56px; height: 56px; margin: 0 auto 12px; border-radius: 14px;
        background: var(--brand-primary); color: #fff;
        display: grid; place-items: center; font-size: 28px;
    }
</style>
