<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesi&oacute;n | EasyBase</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|libre-baskerville:400,700" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body class="auth-body">
    <main class="auth-shell">
        <a class="brand auth-brand" href="{{ route('home') }}" aria-label="EasyBase">
            <img src="{{ asset('img/logoicono.png') }}" alt="EasyBase">
            <span>EasyBase</span>
        </a>

        <section class="auth-card glass-strong" aria-labelledby="login-title">
            <p class="feature-badge glass">Bienvenido</p>
            <h2 id="login-title">Iniciar sesi&oacute;n</h2>
            <p class="auth-copy">Entra para consultar y administrar la informaci&oacute;n de tu escuela.</p>

            @if (session('status'))
                <div class="auth-alert auth-alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="auth-alert auth-alert-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form class="login-form" action="{{ route('login.attempt') }}" method="post">
                @csrf

                <label>
                    Correo electr&oacute;nico
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="caleb9pp@gmail.com" autocomplete="email" required autofocus>
                </label>

                <label>
                    Contrase&ntilde;a
                    <input type="password" name="password" placeholder="Tu contrase&ntilde;a" autocomplete="current-password" required>
                </label>

                <div class="form-row">
                    <label class="remember-field">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        Recordarme
                    </label>
                    <a href="{{ route('home') }}#contacto">Solicitar soporte</a>
                </div>

                <button class="primary-button form-button" type="submit">Entrar al dashboard</button>
            </form>

            <p class="auth-note">&iquest;Todav&iacute;a no tienes acceso? <a href="{{ route('home') }}#contacto">Solicita una demo</a></p>
        </section>
    </main>
</body>
</html>
