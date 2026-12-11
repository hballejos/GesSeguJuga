<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>Contraseña nueva · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body class="fondo-ingreso">
<div class="centro">
    <div class="caja-login">
        <div class="panel">
            <div class="ingreso-marca">
                <img src="{{ \App\Support\Marca::logoClub() ?? \App\Support\Marca::logoSistema() }}" alt="">
                <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
                <p class="suave">Elegí una contraseña nueva</p>
            </div>
            @include('partials.alertas')
            <form method="POST" action="{{ route('clave.restablecer') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="campo"><label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></div>
                <div class="campo"><label for="password">Contraseña nueva (mínimo 8)</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" autofocus></div>
                <div class="campo"><label for="password_confirmation">Repetir la contraseña</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
                <button class="btn" style="width:100%;justify-content:center">Guardar contraseña</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
