@extends('layouts.app')
@section('titulo', 'Copias de seguridad')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Copias de seguridad</h1>
        <span class="suave">Copias diarias cifradas en Google Drive y una semanal en el servidor.</span>
    </div>
</div>

@if ($estado['alerta'])
    <div class="alerta aviso">{{ $estado['alerta'] }}</div>
@elseif ($estado['ultima'])
    <div class="alerta ok">Última copia en Google Drive: {{ $estado['ultima']->created_at->format('d/m/Y H:i') }} ({{ $estado['ultima']->created_at->diffForHumans() }}).</div>
@endif

<div class="grilla g2">
    {{-- ---------- 1. Google Drive ---------- --}}
    <div class="panel">
        <h2>1. Google Drive</h2>
        @if (! $googleConfigurado)
            <div class="alerta aviso" style="margin:0">
                La conexión con Google todavía no está habilitada en esta instalación (falta la aplicación de Google de HB Tecnología:
                ver sección 9 del LEEME). Mientras tanto funciona la copia semanal en el servidor.
            </div>
        @elseif ($conectado)
            <p><span class="cartel ok">CONECTADO</span> @if ($email) con <b>{{ $email }}</b> @endif</p>
            <p class="ayuda">Las copias se guardan en la carpeta <b>"Gestión de Clubes – {{ \App\Support\Marca::nombreClub() }}"</b> de esa cuenta.
                El sistema solo puede ver los archivos que él mismo creó.</p>
            <div class="acciones">
                <form method="POST" action="{{ route('respaldos.probar') }}" class="inline">@csrf<button class="btn sec chico">Probar conexión</button></form>
                <a class="btn sec chico" href="{{ route('respaldos.google') }}">Conectar otra cuenta</a>
                <form method="POST" action="{{ route('respaldos.desconectar') }}" class="inline" data-confirmar="¿Desconectar Google Drive? Las copias que ya están en Drive no se borran.">@csrf<button class="btn peligro chico">Desconectar</button></form>
            </div>
        @else
            <p><span class="cartel gris">SIN CONECTAR</span></p>
            <p>Tocá el botón: el sistema te muestra un código, lo escribís en <b>google.com/device</b> (desde la compu o el celular),
                elegís la cuenta de Google del club y aceptás. Nada más.</p>
            <a class="btn" href="{{ route('respaldos.google') }}">Conectar con Google Drive</a>
        @endif

        <details style="margin-top:12px">
            <summary class="suave">Avanzado: usar una aplicación de Google propia @if ($appPropia)<span class="cartel azul">en uso</span>@endif</summary>
            <p class="ayuda">Solo si el club prefiere su propio proyecto en Google Cloud (cliente OAuth tipo "TVs y dispositivos de entrada limitada",
                con la API de Google Drive habilitada). Al cambiarla hay que volver a conectar.</p>
            <form method="POST" action="{{ route('respaldos.google.propia') }}">
                @csrf
                <div class="campo"><label>ID de cliente</label><input type="text" name="google_propio_id" value="{{ $appPropiaId }}" placeholder="....apps.googleusercontent.com"></div>
                <div class="campo"><label>Secreto del cliente</label><input type="password" name="google_propio_secreto" autocomplete="off"></div>
                <div class="acciones"><button class="btn sec chico">Usar esta aplicación</button>
                    @if ($appPropia)<button class="btn peligro chico" name="quitar" value="1" formnovalidate>Volver a la de HB</button>@endif</div>
            </form>
        </details>
    </div>

    {{-- ---------- 2. Clave de cifrado ---------- --}}
    <div class="panel">
        <h2>2. Clave de cifrado</h2>
        @if ($claveIlegible)
            <div class="alerta mal">La clave guardada no se puede leer (cambió la configuración del servidor). Cargala de nuevo.</div>
        @elseif ($tieneClave)
            <p><span class="cartel ok">CARGADA</span> <span class="suave">el {{ fecha($claveFecha, 'd/m/Y H:i') }}</span></p>
        @endif
        <p class="ayuda" style="margin-top:0">Las copias se cifran con esta clave antes de subirlas: en Google nadie puede leerlas.
            <b>Sin esta clave las copias no se pueden recuperar.</b> Guardala en un gestor de contraseñas y en papel, en un lugar seguro.</p>
        <details @if (! $tieneClave) open @endif>
            <summary>{{ $tieneClave ? 'Cambiar la clave' : 'Cargar la clave' }}</summary>
            <form method="POST" action="{{ route('respaldos.clave') }}">
                @csrf
                <div class="campo"><label>Clave (mínimo 12 caracteres)</label><input type="password" name="clave" required minlength="12" autocomplete="new-password"></div>
                <div class="campo"><label>Repetir la clave</label><input type="password" name="clave_confirmation" required minlength="12" autocomplete="new-password"></div>
                <label class="check"><input type="checkbox" name="guardada" value="1" required> Guardé la clave en un lugar seguro</label>
                @if ($tieneClave)<p class="ayuda">Si la cambiás, las copias anteriores se siguen abriendo solo con la clave vieja.</p>@endif
                <button class="btn chico" style="margin-top:8px">Guardar clave</button>
            </form>
        </details>
    </div>
</div>

{{-- ---------- 3. Programación ---------- --}}
<form method="POST" action="{{ route('respaldos.guardar') }}" class="panel">
    @csrf
    <h2>3. Cuándo se hacen</h2>
    <div class="fila">
        <div class="campo">
            <label class="check"><input type="checkbox" name="drive_activo" value="1" @checked($valores['drive_activo'] === '1')> Copia diaria en Google Drive</label>
            <div class="ayuda">Copia completa: base de datos y todos los archivos adjuntos (fotos, documentos, certificados) en un solo archivo cifrado. Se guardan las de los últimos 30 días y una por mes durante un año.</div>
        </div>
        <div class="campo"><label>A partir de la hora</label>
            <select name="hora">
                @for ($h = 0; $h < 24; $h++)
                    <option value="{{ $h }}" @selected((int) $valores['hora'] === $h)>{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00</option>
                @endfor
            </select>
        </div>
    </div>
    <div class="fila">
        <div class="campo">
            <label class="check"><input type="checkbox" name="local_activo" value="1" @checked($valores['local_activo'] === '1')> Copia semanal en el servidor</label>
            <div class="ayuda">Base + archivos en un .zip, para restaurar rápido sin bajar nada.</div>
        </div>
        <div class="campo"><label>Día</label>
            <select name="local_dia">
                @foreach (['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'] as $i => $dia)
                    <option value="{{ $i }}" @selected((int) $valores['local_dia'] === $i)>{{ $dia }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo"><label>Guardar las últimas</label>
            <select name="local_cantidad">
                @foreach ([2, 4, 8, 12] as $n)<option value="{{ $n }}" @selected((int) $valores['local_cantidad'] === $n)>{{ $n }} copias</option>@endforeach
            </select>
        </div>
    </div>
    <button class="btn">Guardar</button>

    <details style="margin-top:14px">
        <summary>Tarea programada del servidor (se configura una sola vez)</summary>
        <p>Para que las copias se hagan solas, en el cPanel → <b>Trabajos de cron</b> (Cron Jobs) agregá una tarea con
            <b>Minuto:</b> <code>*/15</code> y el resto en <code>*</code>, con este comando:</p>
        <pre class="comando">{{ $cron }}</pre>
        <p class="ayuda">El sistema revisa cada 15 minutos si corresponde hacer una copia. En "Correo electrónico de cron" poné tu email:
            solo te va a escribir si una copia falla.</p>
    </details>
</form>

{{-- ---------- 4. Historial ---------- --}}
<div class="panel">
    <h2>
        <span>4. Historial</span>
        <span class="acciones">
            @if ($conectado && $tieneClave)
                <form method="POST" action="{{ route('respaldos.ahora') }}" class="inline" data-confirmar="¿Hacer ahora una copia en Google Drive? Puede tardar unos minutos.">
                    @csrf <input type="hidden" name="destino" value="drive"><button class="btn chico">Copia en Drive ahora</button></form>
            @endif
            <form method="POST" action="{{ route('respaldos.ahora') }}" class="inline" data-confirmar="¿Hacer ahora una copia en el servidor?">
                @csrf <input type="hidden" name="destino" value="local"><button class="btn sec chico">Copia en el servidor ahora</button></form>
        </span>
    </h2>
    <div class="tabla-env"><table>
        <thead><tr><th>Fecha</th><th>Dónde</th><th>Estado</th><th class="num">Tamaño</th><th>Detalle</th><th></th></tr></thead>
        <tbody>
        @forelse ($historial as $r)
            <tr>
                <td>{{ $r->created_at->format('d/m/Y H:i') }}<div class="suave">{{ match ($r->origen) { 'programada' => 'automática', 'restauracion' => 'antes de restaurar', default => 'manual' } }}{{ $r->origen !== 'programada' && $r->usuario ? ' · '.$r->usuario->name : '' }}</div></td>
                <td>{{ $r->destinoNombre() }}</td>
                <td>
                    @switch($r->estado)
                        @case('ok') <span class="cartel ok">OK</span> @break
                        @case('error') <span class="cartel mal">FALLÓ</span> @break
                        @default <span class="cartel aviso">EN CURSO</span>
                    @endswitch
                </td>
                <td class="num">{{ $r->tamanoTexto() }}</td>
                <td style="max-width:420px">{{ $r->mensaje }}</td>
                <td class="num">
                    @if ($r->estado === 'ok' && (($r->destino === 'drive' && $r->drive_id) || ($r->destino === 'local' && $r->archivo)))
                        <a class="btn sec chico" href="{{ route('respaldos.descargar', $r) }}">{{ $r->destino === 'drive' ? 'Descargar base' : 'Descargar .zip' }}</a>
                        <a class="btn peligro chico" href="{{ route('respaldos.restaurar', ['respaldo' => $r->id]) }}">Restaurar</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">Todavía no se hizo ninguna copia.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <p class="ayuda">"Descargar base" baja la copia de Drive ya descifrada (.sql.gz). "Restaurar" vuelve todo el sistema al momento de esa copia
        (antes guarda automáticamente una copia de cómo está ahora).</p>
</div>

{{-- ---------- 5. Restaurar ---------- --}}
<div class="panel">
    <h2>5. Restaurar</h2>
    <p>Para volver a una copia del historial usá su botón <b>Restaurar</b>. Para una copia que no está en la lista
        (por ejemplo, en una instalación nueva) subí el archivo:</p>
    <div class="acciones">
        <a class="btn sec" href="{{ route('respaldos.restaurar') }}">Restaurar desde un archivo…</a>
        @if ($conectado && $tieneClave)
            <form method="POST" action="{{ route('respaldos.adjuntos') }}" class="inline" data-confirmar="¿Bajar de Drive los archivos adjuntos que falten? Puede tardar unos minutos.">
                @csrf<button class="btn sec">Recuperar adjuntos desde Drive</button></form>
        @endif
    </div>
    <p class="ayuda">"Recuperar adjuntos desde Drive" baja solo los estudios, recetas y fotos que faltan en el servidor o están dañados. No borra nada.</p>
</div>
@endsection
