@extends('layouts.app')
@section('titulo', 'Datos del club')

@section('contenido')
<div class="encabezado"><h1>Datos del club</h1></div>

<form method="POST" action="{{ route('config.guardar') }}" class="panel">
    @csrf
    <div class="fila">
        <div class="campo"><label>Nombre del club *</label><input type="text" name="nombre_club" value="{{ old('nombre_club', $valores['nombre_club']) }}" required></div>
        <div class="campo"><label>Dirección</label><input type="text" name="direccion_club" value="{{ old('direccion_club', $valores['direccion_club']) }}"></div>
        <div class="campo"><label>Teléfono</label><input type="text" name="telefono_club" value="{{ old('telefono_club', $valores['telefono_club']) }}"></div>
    </div>
    <p class="ayuda">Estos datos salen en el encabezado del recibo.</p>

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
    <button class="btn">Guardar</button>
</form>
@endsection
