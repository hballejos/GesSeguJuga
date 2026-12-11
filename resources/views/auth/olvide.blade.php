<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>Olvidé mi contraseña · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body class="fondo-ingreso">
<div class="centro">
    <div class="caja-login">
        <div class="panel">
            <div class="ingreso-marca">
                <img src="{{ \App\Support\Marca::logoClub() ?? \App\Support\Marca::logoSistema() }}" alt="">
                <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
                <p class="suave">Olvidé mi contraseña</p>
            </div>
            @include('partials.alertas')
            @if ($correo)
                <p>Escribí tu email y te mandamos un link para elegir una contraseña nueva.</p>
                <form method="POST" action="{{ route('clave.enviar') }}">
                    @csrf
                    <div class="campo"><label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
                    <button class="btn" style="width:100%;justify-content:center">Enviarme el link</button>
                </form>
            @else
                <div class="alerta aviso">El envío de correos todavía no está configurado.
                    Pedile al administrador del sistema que te ponga una contraseña temporal (Configuración → Usuarios → Blanquear).</div>
            @endif
            <p style="text-align:center;margin-bottom:0"><a href="{{ route('login') }}">Volver a ingresar</a></p>
        </div>
    </div>
</div>
</body>
</html>
