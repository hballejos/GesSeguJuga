@extends('layouts.app')
@section('titulo', 'Inicio')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Inicio</h1>
        <span class="suave">{{ now()->translatedFormat('l j \d\e F \d\e Y') }}</span>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('pagos.buscar') }}">Cobrar cuota</a>
        <a class="btn sec" href="{{ route('jugadores.create') }}">Nuevo jugador</a>
        <a class="btn sec" href="{{ route('siniestros.create') }}">Nuevo siniestro</a>
    </div>
</div>

@if ($respaldo && $respaldo['alerta'])
    <div class="alerta aviso">{{ $respaldo['alerta'] }} <a href="{{ route('respaldos.index') }}">Ver copias de seguridad</a></div>
@endif

@unless ($cuotasMesGeneradas)
    <div class="alerta aviso">
        Todavía no se generaron las cuotas de <b>{{ periodo_texto($periodoActual) }}</b>.
        <form method="POST" action="{{ route('cuotas.generar') }}" class="inline" data-confirmar="¿Generar las cuotas de {{ periodo_texto($periodoActual) }}?">
            @csrf <input type="hidden" name="periodo" value="{{ $periodoActual }}">
            <button class="btn chico">Generar ahora</button>
        </form>
    </div>
@endunless

<div class="grilla g4" style="margin-bottom:16px">
    <a class="tarjeta" href="{{ route('jugadores.index') }}">
        <div class="etiqueta">Jugadores activos</div>
        <div class="valor">{{ $jugadoresActivos }}</div>
    </a>
    <a class="tarjeta {{ $sinSeguro ? 'mal' : 'ok' }}" href="{{ route('jugadores.index', ['seguro' => 'sin']) }}">
        <div class="etiqueta">Activos SIN seguro vigente</div>
        <div class="valor">{{ $sinSeguro }}</div>
    </a>
    <a class="tarjeta {{ $deudaTotal > 0 ? 'mal' : 'ok' }}" href="{{ route('cuotas.deudores') }}">
        <div class="etiqueta">Deuda total ({{ $deudores }} jugadores)</div>
        <div class="valor">{{ pesos($deudaTotal) }}</div>
    </a>
    <a class="tarjeta" href="{{ route('siniestros.index') }}">
        <div class="etiqueta">Siniestros abiertos</div>
        <div class="valor">{{ $siniestrosAbiertos }}</div>
    </a>
</div>

<div class="grilla g2">
    <div class="panel">
        <h2>Caja de hoy <a href="{{ route('caja.index') }}" class="btn sec chico">Ver caja</a></h2>
        <table>
            <thead><tr><th>Medio</th><th class="num">Ingresos</th><th class="num">Egresos</th><th class="num">Neto</th></tr></thead>
            <tbody>
            @foreach (\App\Models\Pago::MEDIOS as $clave => $nombre)
                @php($fila = $cajaHoy->get($clave))
                <tr>
                    <td>{{ $nombre }}</td>
                    <td class="num">{{ pesos($fila->ingresos ?? 0) }}</td>
                    <td class="num">{{ pesos($fila->egresos ?? 0) }}</td>
                    <td class="num"><b>{{ pesos(($fila->ingresos ?? 0) - ($fila->egresos ?? 0)) }}</b></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h2>Siniestros sin denunciar al seguro</h2>
        @forelse ($sinDenunciar as $s)
            @php($dias = (int) $s->fecha->diffInDays(now()->startOfDay(), true))
            <div style="display:flex;justify-content:space-between;gap:8px;padding:6px 0;border-bottom:1px solid var(--borde)">
                <a href="{{ route('siniestros.show', $s) }}">{{ $s->jugador->nombre_completo }} – {{ fecha($s->fecha) }}</a>
                <span class="cartel {{ $dias >= $plazoDenuncia ? 'mal' : 'aviso' }}">hace {{ $dias }} día(s)</span>
            </div>
        @empty
            <p class="suave">No hay siniestros pendientes de denuncia.</p>
        @endforelse
        <p class="ayuda">Se marcan en rojo los que superan {{ $plazoDenuncia }} días (se cambia en Datos del club).</p>
    </div>
</div>

<div class="panel">
    <h2>Pólizas que vencen pronto</h2>
    @if ($polizasPorVencer->isEmpty())
        <p class="suave">No hay pólizas por vencer en los próximos {{ cfg('dias_aviso_poliza', '30') }} días.</p>
    @else
        <div class="tabla-env"><table>
            <thead><tr><th>Jugador</th><th>Aseguradora</th><th>Póliza</th><th>Vence</th></tr></thead>
            <tbody>
            @foreach ($polizasPorVencer as $p)
                <tr>
                    <td><a href="{{ route('jugadores.show', $p->jugador) }}">{{ $p->jugador->nombre_completo }}</a></td>
                    <td>{{ $p->aseguradora->nombre }}</td>
                    <td>{{ $p->numero }}</td>
                    <td><span class="cartel aviso">{{ fecha($p->hasta) }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
@endsection
