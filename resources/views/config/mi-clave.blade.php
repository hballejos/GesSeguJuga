@extends(auth()->user()->usaMovil() ? 'layouts.movil' : 'layouts.app')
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

<div class="panel" style="max-width:640px">
    <h2 style="margin-top:0">Ingreso con huella</h2>
    <p class="ayuda" style="margin-top:0">Registrá tu celular (o tu PC) para entrar con la huella, la cara o el PIN del dispositivo, sin escribir la contraseña.
        La huella no sale del dispositivo: el sistema solo guarda una llave que no sirve en otro lado. Funciona desde la dirección segura (https) del sistema.</p>
    @php($misLlaves = auth()->user()->passkeys)
    @if ($misLlaves->isNotEmpty())
        <table style="margin-bottom:12px">
            <thead><tr><th>Dispositivo</th><th>Registrado</th><th>Último ingreso</th><th></th></tr></thead>
            <tbody>
            @foreach ($misLlaves as $k)
                <tr>
                    <td>{{ $k->nombre }}</td>
                    <td>{{ $k->created_at->format('d/m/Y') }}</td>
                    <td>{{ $k->ultimo_uso ? $k->ultimo_uso->format('d/m/Y H:i') : '—' }}</td>
                    <td><form method="POST" action="{{ route('huella.quitar', $k) }}" data-confirmar="¿Quitar el ingreso con huella de {{ $k->nombre }}?">
                        @csrf @method('DELETE') <button class="btn peligro chico">Quitar</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <div id="huella-aviso-registro" class="alerta mal" hidden></div>
    <form data-huella-registrar="{{ route('huella.registrar') }}" data-opciones="{{ route('huella.registro.opciones') }}" class="filtros">
        <div style="flex:1;min-width:200px"><label>Nombre de este dispositivo</label>
            <input type="text" name="nombre" maxlength="80" required placeholder="Mi celular, PC de la secretaría…"></div>
        <div><button class="btn">Registrar este dispositivo</button></div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/huella.js') }}?v=1"></script>
@endpush
