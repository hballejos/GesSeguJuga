@extends('layouts.app')
@section('titulo', 'Datos del club')

@section('contenido')
<div class="encabezado"><h1>Datos del club</h1></div>

<form method="POST" action="{{ route('config.guardar') }}" enctype="multipart/form-data">
    @csrf
    <div class="panel">
        <h2>Identidad del club</h2>
        <div class="grilla g2">
            <div>
                <div class="campo"><label>Nombre del club *</label><input type="text" name="nombre_club" value="{{ old('nombre_club', $valores['nombre_club']) }}" required></div>
                <div class="campo"><label>Texto debajo del nombre</label><input type="text" name="subtitulo" value="{{ old('subtitulo', $valores['subtitulo']) }}">
                    <div class="ayuda">Aparece en el menú y en la pantalla de ingreso.</div></div>
            </div>
            <div>
                <label>Logo del club</label>
                <div class="logo-config">
                    <div class="logo-muestra">
                        @if ($logo)
                            <img src="{{ $logo }}" alt="Logo del club">
                        @else
                            <span class="suave">Sin logo</span>
                        @endif
                    </div>
                    <div style="flex:1">
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
                        <div class="ayuda">PNG, JPG o WEBP de hasta 2 MB. Mejor cuadrado y con fondo transparente. Sale en el menú, el ingreso, los recibos (también como marca de agua) y las fichas.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Colores</h2>
        <div class="paletas">
            @foreach ($paletas as $clave => $p)
                <label class="paleta">
                    <input type="radio" name="paleta" value="{{ $clave }}" @checked(old('paleta', $valores['paleta']) === $clave)>
                    <span class="paleta-muestra"><span style="background:{{ $p['lateral'] }}"></span><span style="background:{{ $p['primario'] }}"></span></span>
                    {{ $p['nombre'] }}
                </label>
            @endforeach
            <label class="paleta">
                <input type="radio" name="paleta" value="propia" @checked(old('paleta', $valores['paleta']) === 'propia')>
                <span class="paleta-muestra"><span style="background:{{ $valores['color_lateral'] ?: '#13294b' }}"></span><span style="background:{{ $valores['color_primario'] ?: '#1f5fbf' }}"></span></span>
                Colores propios
            </label>
        </div>
        <div class="fila" data-colores-propios style="margin-top:12px">
            <div class="campo"><label>Color principal (botones y enlaces)</label>
                <input type="color" name="color_primario" value="{{ old('color_primario', $valores['color_primario'] ?: $colores['primario']) }}"></div>
            <div class="campo"><label>Color del menú lateral</label>
                <input type="color" name="color_lateral" value="{{ old('color_lateral', $valores['color_lateral'] ?: $colores['lateral']) }}"></div>
        </div>
        <p class="ayuda">Al guardar se aplican en todo el sistema. Elegí colores con buen contraste para que se lean bien los textos.</p>
    </div>

    <div class="panel">
        <h2>Datos de contacto <small class="suave">(salen en los recibos y las fichas)</small></h2>
        <div class="fila">
            <div class="campo"><label>Dirección</label><input type="text" name="direccion_club" value="{{ old('direccion_club', $valores['direccion_club']) }}"></div>
            <div class="campo"><label>Teléfono</label><input type="text" name="telefono_club" value="{{ old('telefono_club', $valores['telefono_club']) }}"></div>
            <div class="campo"><label>Email</label><input type="email" name="email_club" value="{{ old('email_club', $valores['email_club']) }}"></div>
            <div class="campo"><label>CUIT</label><input type="text" name="cuit_club" value="{{ old('cuit_club', $valores['cuit_club']) }}"></div>
        </div>
    </div>

    <div class="panel">
        <h2>Mensajes y avisos</h2>
        <div class="campo"><label>Mensaje de WhatsApp al enviar un recibo</label>
            <textarea name="mensaje_recibo">{{ old('mensaje_recibo', $valores['mensaje_recibo']) }}</textarea>
            <div class="ayuda">Variables: {tutor} {jugador} {numero} {monto} {link}</div></div>
        <div class="campo"><label>Mensaje de WhatsApp para recordar deuda</label>
            <textarea name="mensaje_deuda">{{ old('mensaje_deuda', $valores['mensaje_deuda']) }}</textarea>
            <div class="ayuda">Variables: {tutor} {jugador} {monto} {cuotas}</div></div>
        <div class="fila">
            <div class="campo"><label>Avisar pólizas que vencen en (días)</label><input type="number" min="1" max="365" name="dias_aviso_poliza" value="{{ old('dias_aviso_poliza', $valores['dias_aviso_poliza']) }}"></div>
            <div class="campo"><label>Plazo para denunciar un siniestro (días)</label><input type="number" min="1" max="90" name="dias_plazo_denuncia" value="{{ old('dias_plazo_denuncia', $valores['dias_plazo_denuncia']) }}"></div>
        </div>
    </div>

    <div class="panel">
        <h2>Correo saliente <small class="suave">(para "olvidé mi contraseña")</small>
            @if ($valores['correo_configurado'])<span class="cartel ok">configurado</span>@else<span class="cartel gris">sin configurar</span>@endif</h2>
        <p class="ayuda" style="margin-top:0">Usá una casilla del dominio del club creada en el cPanel (Cuentas de correo → "Conectar dispositivos"
            muestra el servidor y el puerto), o una de Gmail con "contraseña de aplicación". Si no se configura, el Administrador
            puede igual blanquear contraseñas desde Usuarios.</p>
        <div class="fila">
            <div class="campo"><label>Servidor SMTP</label><input type="text" name="correo_host" value="{{ old('correo_host', $valores['correo_host']) }}" placeholder="mail.club.com.ar"></div>
            <div class="campo"><label>Seguridad</label><select name="correo_seguridad">
                <option value="tls" @selected(old('correo_seguridad', $valores['correo_seguridad']) !== 'ssl')>TLS (puerto 587)</option>
                <option value="ssl" @selected(old('correo_seguridad', $valores['correo_seguridad']) === 'ssl')>SSL (puerto 465)</option>
            </select></div>
            <div class="campo"><label>Puerto</label><input type="number" name="correo_puerto" value="{{ old('correo_puerto', $valores['correo_puerto']) }}" placeholder="587"></div>
        </div>
        <div class="fila">
            <div class="campo"><label>Usuario (email de la casilla)</label><input type="text" name="correo_usuario" value="{{ old('correo_usuario', $valores['correo_usuario']) }}" autocomplete="off"></div>
            <div class="campo"><label>Contraseña de la casilla</label><input type="password" name="correo_clave" autocomplete="new-password"
                    placeholder="{{ $valores['correo_tiene_clave'] ? '•••••••• (guardada; dejar vacío para no cambiar)' : '' }}"></div>
            <div class="campo"><label>Remitente (si es distinto del usuario)</label><input type="email" name="correo_remitente" value="{{ old('correo_remitente', $valores['correo_remitente']) }}"></div>
            <div class="campo"><label>Nombre del remitente</label><input type="text" name="correo_nombre" value="{{ old('correo_nombre', $valores['correo_nombre']) }}" placeholder="{{ \App\Support\Marca::nombreClub() }}"></div>
        </div>
        @if ($valores['correo_tiene_clave'])<label class="check"><input type="checkbox" name="correo_quitar_clave" value="1"> Borrar la contraseña guardada</label>@endif
    </div>

    <button class="btn">Guardar</button>
</form>

<form method="POST" action="{{ route('config.correo.probar') }}" style="margin-top:10px" class="inline">
    @csrf <button class="btn sec chico">Mandarme un correo de prueba</button>
</form>

@if ($logo)
    <form method="POST" action="{{ route('config.quitar-logo') }}" data-confirmar="¿Quitar el logo del club?" style="margin-top:10px">
        @csrf @method('DELETE') <button class="btn peligro chico">Quitar logo</button>
    </form>
@endif
@endsection
