@extends('layouts.app')
@section('titulo', 'Cierre de caja')

@section('contenido')
<div class="encabezado">
    <div><h1>Cierre de caja (arqueo)</h1><span class="suave">Contá el efectivo y compará con lo que dice el sistema. Las transferencias se controlan contra el banco.</span></div>
    <div class="acciones"><a class="btn sec" href="{{ route('caja.index') }}">Movimientos</a></div>
</div>

<div class="grilla g2">
    <div class="panel">
        <h2>Día a cerrar</h2>
        <form method="GET" class="filtros">
            <div><label>Fecha</label><input type="date" name="fecha" value="{{ $fecha }}" max="{{ now()->format('Y-m-d') }}" onchange="this.form.submit()"></div>
        </form>
        <table>
            <tbody>
                <tr><td>Ingresos en efectivo del día</td><td class="num">{{ pesos($resumen['efectivo_ingresos']) }}</td></tr>
                <tr><td>Egresos en efectivo del día</td><td class="num">− {{ pesos($resumen['efectivo_egresos']) }}</td></tr>
                <tr><td><b>Efectivo que debería haber en caja</b> (acumulado al {{ fecha($fecha) }})</td><td class="num"><b>{{ pesos($resumen['saldo_efectivo']) }}</b></td></tr>
                <tr><td>Transferencias recibidas del día (a controlar con el banco)</td><td class="num">{{ pesos($resumen['transferencias']) }}</td></tr>
            </tbody>
        </table>
    </div>
    <div class="panel">
        <h2>Registrar arqueo</h2>
        <form method="POST" action="{{ route('caja.cerrar') }}">
            @csrf
            <input type="hidden" name="fecha" value="{{ $fecha }}">
            <div class="campo"><label>Efectivo contado ($)</label><input type="number" step="0.01" min="0" name="efectivo_contado" required style="font-size:18px"></div>
            <div class="campo"><label>Observaciones</label><textarea name="observaciones" placeholder="Ej.: se retiraron $50.000 para depositar"></textarea></div>
            <button class="btn">Guardar cierre del {{ fecha($fecha) }}</button>
        </form>
        <p class="ayuda">Si sacás efectivo para depositar en el banco, registralo antes como egreso "Depósito en banco".</p>
    </div>
</div>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Fecha</th><th class="num">Según sistema</th><th class="num">Contado</th><th class="num">Diferencia</th><th class="num">Transferencias</th><th>Observaciones</th><th>Usuario</th></tr></thead>
        <tbody>
        @forelse ($cierres as $c)
            <tr>
                <td>{{ fecha($c->fecha) }}</td>
                <td class="num">{{ pesos($c->efectivo_sistema) }}</td>
                <td class="num">{{ pesos($c->efectivo_contado) }}</td>
                <td class="num">
                    @if (abs((float) $c->diferencia) < 0.01)<span class="cartel ok">OK</span>
                    @else<span class="cartel mal">{{ pesos($c->diferencia) }}</span>@endif
                </td>
                <td class="num">{{ pesos($c->transferencias) }}</td>
                <td>{{ $c->observaciones }}</td>
                <td>{{ $c->usuario?->name }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="suave">Todavía no hay cierres.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $cierres->links() }}
@endsection
