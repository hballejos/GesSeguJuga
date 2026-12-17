@extends('layouts.app')
@section('titulo', 'Restaurar una copia')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Restaurar una copia</h1>
        <span class="suave">Vuelve todos los datos del sistema al momento de la copia.</span>
    </div>
    <div class="acciones"><a class="btn sec" href="{{ route('respaldos.index') }}">Volver</a></div>
</div>

<div class="alerta mal">
    <b>Atención:</b> se reemplazan <b>todos</b> los datos (jugadores, cobros, caja, siniestros, usuarios y contraseñas)
    por los de la copia. Lo que se cargó después de esa fecha se pierde.<br>
    Antes de empezar, el sistema guarda automáticamente una copia de cómo está todo ahora (en el servidor),
    así que si te equivocás de copia podés volver atrás restaurando esa.
</div>

<form method="POST" action="{{ route('respaldos.restaurar.hacer') }}" enctype="multipart/form-data" class="panel" data-confirmar="¿Seguro? Se reemplazan todos los datos del sistema por los de la copia.">
    @csrf
    @if ($respaldo)
        <input type="hidden" name="respaldo" value="{{ $respaldo->id }}">
        <h2>Copia elegida</h2>
        <p><b>{{ $respaldo->created_at->format('d/m/Y H:i') }}</b> · {{ $respaldo->destinoNombre() }} · {{ $respaldo->tamanoTexto() }}<br>
            <span class="suave">{{ $respaldo->mensaje }}</span></p>
        @if ($respaldo->destino === 'drive')
            @if ($claveDistinta || ! $tieneClave)
                <div class="campo"><label>Clave de la copia</label>
                    <input type="password" name="clave_copia" autocomplete="off" required>
                    <div class="ayuda">{{ $tieneClave ? 'Esta copia se hizo con una clave anterior: escribí esa clave.' : 'Escribí la clave de cifrado con la que se hizo la copia.' }}</div>
                </div>
            @endif
            <label class="check"><input type="checkbox" name="adjuntos" value="1" @checked($driveOk)> También recuperar desde Drive los archivos adjuntos (estudios, recetas, fotos) que falten</label>
            <p class="ayuda">Los archivos que hay ahora en el servidor no se borran; solo se bajan los que faltan o están distintos.</p>
        @else
            <p class="ayuda">Se restauran la base y los archivos adjuntos que trae el .zip. Los archivos que hay ahora no se borran.</p>
        @endif
    @else
        <h2>Restaurar desde un archivo</h2>
        <p>Sirve para una instalación nueva o para una copia que ya no está en el historial. Se puede subir:</p>
        <ul>
            <li>una copia bajada de Google Drive (<code>copia_…zip.enc</code>, completa; o <code>base_…sql.gz.enc</code>, las anteriores que tenían solo la base), que se descifra con la clave;</li>
            <li>una copia del servidor (<code>copia_…zip</code>), con la base y los adjuntos;</li>
            <li>una base ya descifrada (<code>.sql.gz</code>), incluso las de <code>respaldo.sh</code>.</li>
        </ul>
        <div class="campo"><label>Archivo (máximo {{ $maxSubida }})</label><input type="file" name="archivo" required accept=".enc,.zip,.gz"></div>
        <div class="campo"><label>Clave de la copia (solo para .enc)</label>
            <input type="password" name="clave_copia" autocomplete="off">
            <div class="ayuda">Si la dejás vacía se usa la clave cargada en el sistema.</div>
        </div>
        <p class="ayuda">Después de restaurar una copia de Drive, los adjuntos se recuperan con el botón "Recuperar adjuntos desde Drive" de la pantalla anterior.</p>
    @endif

    <h2 style="margin-top:18px">Confirmación</h2>
    <div class="fila">
        <div class="campo"><label>Escribí <b>RESTAURAR</b></label><input name="confirmar" required autocomplete="off" pattern="RESTAURAR"></div>
        <div class="campo"><label>Tu contraseña</label><input type="password" name="password" required autocomplete="current-password"></div>
    </div>
    <p class="ayuda">Puede tardar unos minutos. No cierres la página hasta que termine.
        Si después de restaurar te pide entrar de nuevo, usá la contraseña que tenías en la fecha de la copia.</p>
    <button class="btn peligro">Restaurar</button>
</form>
@endsection
