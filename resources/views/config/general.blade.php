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

    <button class="btn">Guardar</button>
</form>

@if ($logo)
    <form method="POST" action="{{ route('config.quitar-logo') }}" data-confirmar="¿Quitar el logo del club?" style="margin-top:10px">
        @csrf @method('DELETE') <button class="btn peligro chico">Quitar logo</button>
    </form>
@endif
@endsection
