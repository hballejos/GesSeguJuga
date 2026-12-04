<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta · {{ cfg('nombre_club', 'Club') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#16263d">
    <link rel="apple-touch-icon" href="{{ asset('img/icono-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
</head>
<body>
<div class="movil">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div><b>{{ cfg('nombre_club', 'Club') }}</b><br><small class="suave">Consulta de jugadores</small></div>
        <div class="acciones">
            @unless (auth()->user()->esConsulta())
                <a class="btn sec chico" href="{{ route('inicio') }}">Sistema</a>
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
                <h2 style="font-size:20px;margin-bottom:2px">{{ $jugador->apellido }}, {{ $jugador->nombre }}</h2>
                <div class="suave">DNI {{ $jugador->dni }}@if ($jugador->edad() !== null) · {{ $jugador->edad() }} años @endif</div>
                @if ($jugador->estado === 'baja')
                    <div class="alerta aviso" style="margin-top:8px">Jugador dado de BAJA</div>
                @endif
                <div style="margin:10px 0">
                    @foreach ($jugador->inscripciones as $i)
                        <span class="cartel azul">{{ $i->descripcion() }}</span>
                    @endforeach
                </div>

                @if ($resumen['poliza'])
                    <div class="seguro-grande ok">CON SEGURO
                        <small>{{ $resumen['poliza']->aseguradora->nombre }} · vence {{ fecha($resumen['poliza']->hasta) }}</small>
                    </div>
                @else
                    <div class="seguro-grande mal">SIN SEGURO<small>No tiene póliza vigente: no puede jugar</small></div>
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
