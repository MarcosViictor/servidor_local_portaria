<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar — Servidor Local de Portaria</title>
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.brand')
</head>
<body class="bg-light">
    <div class="container" style="max-width: 420px;">
        <div class="card shadow-sm mt-5">
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="brand-login-badge">
                        <i class="ph ph-shield-check"></i>
                    </div>
                    <h1 class="h5 fw-bold mb-1">Servidor Local de Portaria</h1>
                    <p class="text-muted mb-0">Controle de acesso de veículos</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail</label>
                        <input id="email" name="email" type="email" class="form-control"
                               value="{{ old('email') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Senha</label>
                        <input id="password" name="password" type="password" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Manter conectado</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Entrar</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
