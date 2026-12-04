<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Servidor Local de Portaria' }}</title>
    {{-- Aplica o menu recolhido antes de pintar, sem piscar o menu aberto. --}}
    <script>
        try { if (localStorage.getItem('portaria-nav-open') === '0') document.documentElement.classList.add('nav-collapsed'); } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.brand')
    @livewireStyles
</head>
<body class="bg-light app-body">
    <div class="app-shell">
        @auth
            <aside class="app-nav">
                <div class="app-nav-top">
                    <a href="{{ route('portaria') }}" class="app-nav-logo" title="Servidor Local de Portaria">
                        <span class="app-nav-logo-icon"><i class="ph ph-shield-check"></i></span>
                        <span class="nav-full">Portaria Local</span>
                    </a>
                    <button type="button" class="app-nav-btn" id="nav-toggle" title="Recolher menu">
                        <i class="ph ph-sidebar-simple"></i>
                    </button>
                </div>

                @php
                    $items = [
                        ['portaria', 'Portaria', 'ph-door-open', null],
                        ['dashboard', 'Acessos', 'ph-pulse', null],
                        ['staff.index', 'Funcionários', 'ph-identification-card', null],
                        ['vehicles', 'Veículos', 'ph-car-simple', null],
                        ['users', 'Usuários', 'ph-users', 'manage-users'],
                        ['settings', 'Comunicação', 'ph-chat-circle-text', 'manage-settings'],
                        ['schedules', 'Agendamentos', 'ph-clock', 'manage-settings'],
                    ];
                @endphp
                <nav class="app-nav-items">
                    @foreach ($items as [$route, $label, $icon, $ability])
                        @if ($ability === null || auth()->user()->can($ability))
                            <a href="{{ route($route) }}" title="{{ $label }}"
                               class="app-nav-link {{ request()->routeIs($route) ? 'active' : '' }}">
                                <i class="ph {{ $icon }}"></i><span class="nav-full">{{ $label }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>

                <form method="POST" action="{{ route('logout') }}" class="app-nav-user">
                    @csrf
                    <span class="app-nav-avatar"><i class="ph ph-user"></i></span>
                    <span class="nav-full app-nav-name">{{ auth()->user()->name }}</span>
                    <button type="submit" class="app-nav-btn app-nav-logout" title="Sair">
                        <i class="ph ph-sign-out"></i>
                    </button>
                </form>
            </aside>
        @endauth

        <div class="app-content">
            <main class="app-main">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        document.getElementById('nav-toggle')?.addEventListener('click', function () {
            var collapsed = document.documentElement.classList.toggle('nav-collapsed');
            this.title = collapsed ? 'Expandir menu' : 'Recolher menu';
            try { localStorage.setItem('portaria-nav-open', collapsed ? '0' : '1'); } catch (e) {}
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @livewireScripts
</body>
</html>
