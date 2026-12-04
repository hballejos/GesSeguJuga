@extends('layouts.app')
@section('titulo', 'Cuotas del mes')

@section('contenido')
<div class="encabezado">
    <div><h1>Cuotas – {{ periodo_texto($periodo) }}</h1></div>
    <div class="acciones">
        <form method="GET" class="acciones">
            <input type="month" name="periodo" value="{{ $periodo }}" onchange="this.form.submit()">
        </form>
        <form method="POST" action="{{ route('cuotas.generar') }}" class="inline" data-confirmar="¿Generar las cuotas de {{ periodo_texto($periodo) }}? Las que ya existen no se duplican.">
            @csrf <input type="hidden" name="periodo" value="{{ $periodo }}">
            <button class="btn">Generar cuotas de {{ periodo_texto($periodo) }}</button>
        </form>
    </div>
</div>

@if (session('sin_tarifa'))
    <div class="alerta mal">
        {{ count(session('sin_tarifa')) }} inscripción(es) sin tarifa configurada (no se les generó cuota).
        Cargá el valor en <a href="{{ route('tarifas.index') }}">Valores de cuota</a> y volvé a generar:
        <ul>@foreach (array_slice(session('sin_tarifa'), 0, 30) as $s)<li>{{ $s }}</li>@endforeach</ul>
        @if (count(session('sin_tarifa')) > 30) <div>… y {{ count(session('sin_tarifa')) - 30 }} más.</div> @endif
    </div>
@endif

<div class="grilla g3" style="margin-bottom:16px">
    <div class="tarjeta"><div class="etiqueta">Cuotas generadas</div><div class="valor">{{ $resumen->cantidad }}</div></div>
    <div class="tarjeta"><div class="etiqueta">Total a cobrar</div><div class="valor">{{ pesos($resumen->total) }}</div></div>
    <div class="tarjeta {{ $resumen->total - $resumen->cobrado > 0 ? 'mal' : 'ok' }}">
        <div class="etiqueta">Cobrado / pendiente</div>
        <div class="valor" style="font-size:18px">{{ pesos($resumen->cobrado) }} / {{ pesos($resumen->total - $resumen->cobrado) }}</div>
    </div>
</div>

<form method="GET" class="filtros">
    <input type="hidden" name="periodo" value="{{ $periodo }}">
    <div><label>Mostrar</label>
        <select name="estado" onchange="this.form.submit()">
            <option value="">Todas</option>
            <option value="pendientes" @selected(request('estado') === 'pendientes')>Pendientes</option>
            <option value="pagadas" @selected(request('estado') === 'pagadas')>Pagadas</option>
        </select>
    </div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Jugador</th><th>Concepto</th><th class="num">Monto</th><th class="num">Pagado</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($cuotas as $c)
            <tr>
                <td><a href="{{ route('jugadores.show', $c->jugador_id) }}">{{ $c->jugador->nombre_completo }}</a></td>
                <td>{{ $c->concepto }}</td>
                <td class="num">{{ pesos($c->monto) }}</td>
                <td class="num">{{ pesos($c->pagado) }}</td>
                <td>
                    @switch($c->estado())
                        @case('pagada') <span class="cartel ok">pagada</span> @break
                        @case('parcial') <span class="cartel aviso">parcial</span> @break
                        @default <span class="cartel mal">pendiente</span>
                    @endswitch
                </td>
                <td class="num">@if ($c->saldo() > 0)<a class="btn sec chico" href="{{ route('pagos.create', $c->jugador_id) }}">Cobrar</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">No hay cuotas para este período. Usá "Generar cuotas".</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $cuotas->links() }}
@endsection
