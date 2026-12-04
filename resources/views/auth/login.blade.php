<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · {{ cfg('nombre_club', 'Club') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#16263d">
</head>
<body>
<div class="centro">
    <div class="caja-login">
        <div class="panel">
            <h1>{{ cfg('nombre_club', 'Club') }}</h1>
            <p class="suave" style="margin-top:0">Control de jugadores, cuotas y seguros</p>
            @include('partials.alertas')
            <form method="POST" action="{{ url('/login') }}">
                @csrf
                <div class="campo">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <div class="campo">
                    <label class="check"><input type="checkbox" name="recordar" value="1"> Mantener la sesión iniciada</label>
                </div>
                <button class="btn" style="width:100%;justify-content:center">Ingresar</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
