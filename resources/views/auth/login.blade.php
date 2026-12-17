<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>Ingresar · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body class="fondo-ingreso">
<div class="centro">
    <div class="caja-login">
        <div class="panel">
            <div class="ingreso-marca">
                <img src="{{ \App\Support\Marca::logoClub() ?? \App\Support\Marca::logoSistema() }}" alt="">
                <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
                <p class="suave">{{ \App\Support\Marca::subtitulo() }}</p>
            </div>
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
            <div id="huella-aviso" class="alerta mal" hidden style="margin:12px 0 0"></div>
            <button type="button" class="btn sec" style="width:100%;justify-content:center;margin-top:10px"
                data-huella-ingresar="{{ route('huella.ingresar') }}" data-opciones="{{ route('huella.opciones') }}">Ingresar con huella</button>
            <p style="text-align:center;margin:12px 0 0"><a href="{{ route('clave.pedir') }}">¿Olvidaste tu contraseña?</a></p>
        </div>
        <div class="pie-sistema">
            <img src="{{ \App\Support\Marca::logoSistema() }}" alt="">
            {{ \App\Support\Marca::SISTEMA }} · HB Tecnología · versión {{ \App\Support\Marca::VERSION }}
        </div>
    </div>
</div>
<script src="{{ asset('js/huella.js') }}?v=1"></script>
</body>
</html>
