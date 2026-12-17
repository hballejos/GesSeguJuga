<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>Consulta · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body>
<div class="movil">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div class="consulta-marca">
            @if ($logoClub = \App\Support\Marca::logoClub())<img src="{{ $logoClub }}" alt="">@endif
            <div><b>{{ \App\Support\Marca::nombreClub() }}</b><br><small class="suave">Consulta de jugadores</small></div>
        </div>
        <div class="acciones">
            @unless (auth()->user()->usaMovil())
                <a class="btn sec chico" href="{{ auth()->user()->paginaInicial() }}">Sistema</a>
            @endunless
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="btn sec chico">Salir</button></form>
        </div>
    </div>

    <form method="GET" action="{{ route('consulta') }}" class="buscador">
        <input type="tel" inputmode="numeric" name="dni" value="{{ $dni }}" placeholder="DNI del jugador" autofocus required>
        <button class="btn">Buscar</button>
    </form>

    @if ($dni !== '')
        <div style="margin-top:16px">
        @if (! $jugador)
            <div class="alerta mal">No hay ningún jugador con DNI {{ $dni }}.</div>
        @else
            <div class="panel">
                <div class="jugador-cabecera">
                    @if ($jugador->fotoUrl())
                        <div class="foto-jugador"><img src="{{ $jugador->fotoUrl() }}" alt="Foto de {{ $jugador->nombre_completo }}"></div>
                    @endif
                    <div>
                        <h2 style="font-size:20px;margin-bottom:2px">{{ $jugador->apellido }}, {{ $jugador->nombre }}</h2>
                        <div class="suave">DNI {{ $jugador->dni }}@if ($jugador->edad() !== null) · {{ $jugador->edad() }} años @endif</div>
                    </div>
                </div>
                @if ($jugador->estado === 'baja')
                    <div class="alerta aviso" style="margin-top:8px">Jugador HISTÓRICO: no está dado de alta en el período</div>
                @endif
                <div style="margin:10px 0">
                    @foreach ($jugador->inscripciones as $i)
                        <span class="cartel azul">{{ $i->descripcion() }}</span>
                    @endforeach
                </div>

                @if ($resumen['seguro']['codigo'] === 'ok')
                    <div class="seguro-grande ok">CON SEGURO
                        <small>{{ $resumen['cobertura']?->nombrePoliza() }} · desde {{ fecha($resumen['cobertura']?->alta) }}</small>
                    </div>
                @elseif ($resumen['seguro']['codigo'] === 'falta')
                    <div class="seguro-grande" style="background:var(--aviso-fondo);color:var(--aviso)">ASEGURADO A MEDIAS
                        <small>Tiene seguro en {{ $resumen['cobertura']?->nombrePoliza() }}, pero falta el alta en otra actividad</small>
                    </div>
                @elseif ($resumen['seguro']['codigo'] === 'baja')
                    <div class="seguro-grande mal">{{ $resumen['seguro']['texto'] }}<small>No está asegurado: no puede jugar</small></div>
                @else
                    <div class="seguro-grande mal">SIN SEGURO<small>{{ $resumen['seguro']['detalle'] ? 'Alta pendiente de enviar a la aseguradora' : 'No está asegurado' }}: no puede jugar</small></div>
                @endif

                <div style="margin-top:10px">
                    @if ($resumen['deuda'] > 0)
                        <div class="seguro-grande" style="background:var(--aviso-fondo);color:var(--aviso)">
                            DEBE {{ pesos($resumen['deuda']) }}
                            <small style="color:var(--aviso)">{{ $resumen['cuotas'] }} cuota(s): {{ $resumen['periodos']->implode(', ') }}</small>
                        </div>
                    @else
                        <div class="seguro-grande" style="background:var(--ok-fondo);color:var(--ok)">CUOTA AL DÍA</div>
                    @endif
                </div>
            </div>
        @endif
        </div>
    @endif

    <p class="ayuda" style="text-align:center;margin-top:24px">
        Para tenerla como app: en el menú del navegador elegí <b>“Agregar a la pantalla de inicio”</b>.
    </p>
</div>
<script>
if ('serviceWorker' in navigator) { navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function(){}); }
</script>
</body>
</html>
