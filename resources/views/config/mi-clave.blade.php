@extends(auth()->user()->esConsulta() ? 'layouts.movil' : 'layouts.app')
@section('titulo', 'Mi contraseña')

@section('contenido')
<div class="encabezado"><h1>Cambiar mi contraseña</h1></div>
<form method="POST" action="{{ route('mi-clave') }}" class="panel" style="max-width:420px">
    @csrf
    <div class="campo"><label>Contraseña actual</label><input type="password" name="actual" required autocomplete="current-password"></div>
    <div class="campo"><label>Nueva contraseña (mín. 8)</label><input type="password" name="password" required autocomplete="new-password"></div>
    <div class="campo"><label>Repetir nueva contraseña</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn">Guardar</button>
</form>
@endsection
