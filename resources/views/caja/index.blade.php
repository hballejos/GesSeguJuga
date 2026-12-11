@extends('layouts.app')
@section('titulo', 'Caja')

@section('contenido')
<div class="encabezado">
    <div><h1>Caja</h1><span class="suave">{{ fecha($desde) }}@if ($hasta !== $desde) al {{ fecha($hasta) }}@endif</span></div>
    <div class="acciones"><a class="btn sec" href="{{ route('caja.cierres') }}">Cierre de caja</a></div>
</div>

<div class="grilla g3" style="margin-bottom:16px">
    <div class="tarjeta">
        <div class="etiqueta">Efectivo del período</div>
        <div class="valor">{{ pesos($totales['efectivo']['neto']) }}</div>
        <small>+{{ pesos($totales['efectivo']['ingresos']) }} / −{{ pesos($totales['efectivo']['egresos']) }}</small>
    </div>
    <div class="tarjeta">
        <div class="etiqueta">Transferencias del período</div>
        <div class="valor">{{ pesos($totales['transferencia']['neto']) }}</div>
        <small>+{{ pesos($totales['transferencia']['ingresos']) }} / −{{ pesos($totales['transferencia']['egresos']) }}</small>
    </div>
    <div class="tarjeta">
        <div class="etiqueta">Efectivo que debería haber hoy en caja</div>
        <div class="valor">{{ pesos($saldoEfectivo) }}</div>
        <small>Acumulado histórico de efectivo</small>
    </div>
</div>

<div class="grilla g2">
    <div class="panel">
        <h2>Ingreso por cobro de cuota</h2>
        <form method="GET" action="{{ route('pagos.buscar') }}" class="filtros">
            <div style="flex:1"><label>DNI del jugador que paga</label><input type="search" name="q" inputmode="numeric" placeholder="Ej.: 45123456" required></div>
            <div><button class="btn">Buscar deuda y cobrar</button></div>
        </form>
        <p class="ayuda">Se vincula con las cuotas adeudadas del jugador y genera el recibo y el ingreso de caja automáticamente.</p>
    </div>
    <div class="panel">
        <h2>Otro ingreso o egreso</h2>
        <form method="POST" action="{{ route('caja.store') }}">
            @csrf
            <div class="fila">
                <div class="campo"><label>Tipo</label>
                    <select name="tipo" data-filtra-categorias>
                        <option value="egreso" @selected(old('tipo', 'egreso') === 'egreso')>Egreso</option>
                        <option value="ingreso" @selected(old('tipo') === 'ingreso')>Ingreso</option>
                    </select></div>
                <div class="campo"><label>Concepto</label>
                    <select name="caja_categoria_id" required>
                        <option value="">—</option>
                        @foreach ($categorias->where('sistema', false) as $c)
                            <option value="{{ $c->id }}" data-tipo="{{ $c->tipo }}" @selected(old('caja_categoria_id') == $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select></div>
                <div class="campo"><label>Medio</label>
                    <select name="medio">
                        @foreach (\App\Models\Pago::MEDIOS as $k => $v)<option value="{{ $k }}" @selected(old('medio') === $k)>{{ $v }}</option>@endforeach
                    </select></div>
                <div class="campo"><label>Monto</label><input type="number" step="0.01" min="0.01" name="monto" value="{{ old('monto') }}" required></div>
                <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ old('fecha', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></div>
            </div>
            <div class="campo"><label>Descripción</label><input type="text" name="descripcion" value="{{ old('descripcion') }}" placeholder="Ej.: árbitros partido vs. Club X"></div>
            <button class="btn">Registrar</button>
        </form>
    </div>
</div>

<form method="GET" class="panel filtros">
    <div><label>Desde</label><input type="date" name="desde" value="{{ $desde }}"></div>
    <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta }}"></div>
    <div><label>Medio</label><select name="medio"><option value="">Todos</option>
        @foreach (\App\Models\Pago::MEDIOS as $k => $v)<option value="{{ $k }}" @selected(request('medio') === $k)>{{ $v }}</option>@endforeach
    </select></div>
    <div><label>Tipo</label><select name="tipo"><option value="">Todos</option>
        <option value="ingreso" @selected(request('tipo') === 'ingreso')>Ingresos</option>
        <option value="egreso" @selected(request('tipo') === 'egreso')>Egresos</option>
    </select></div>
    <div><label>Concepto</label><select name="categoria"><option value="">Todos</option>
        @foreach ($categorias as $c)<option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ ucfirst($c->tipo) }}: {{ $c->nombre }}</option>@endforeach
    </select></div>
    <div><button class="btn">Ver</button></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Fecha</th><th>Concepto</th><th>Detalle</th><th>Medio</th><th class="num">Ingreso</th><th class="num">Egreso</th><th>Usuario</th>@can('caja.anular')<th></th>@endcan</tr></thead>
        <tbody>
        @forelse ($movimientos as $m)
            <tr class="{{ $m->anulado ? 'anulado' : '' }}">
                <td>{{ fecha($m->fecha) }}</td>
                <td>{{ $m->categoria->nombre }}</td>
                <td>
                    @if ($m->pago)
                        <a href="{{ route('pagos.show', $m->pago) }}">{{ $m->descripcion }}</a>
                        @foreach ($m->pago->adjuntos as $a)
                            <a href="{{ route('adjuntos.ver', $a) }}" target="_blank" title="Ver comprobante">📎</a>
                        @endforeach
                    @else
                        {{ $m->descripcion }}
                    @endif
                </td>
                <td>{{ \App\Models\Pago::MEDIOS[$m->medio] ?? $m->medio }}</td>
                <td class="num">{{ $m->tipo === 'ingreso' ? pesos($m->monto) : '' }}</td>
                <td class="num">{{ $m->tipo === 'egreso' ? pesos($m->monto) : '' }}</td>
                <td>{{ $m->usuario?->name }}</td>
                @can('caja.anular')
                    <td>@if (! $m->anulado && ! $m->pago_id)
                        <form method="POST" action="{{ route('caja.anular', $m) }}" data-confirmar="¿Anular este movimiento?">@csrf<button class="btn peligro chico">Anular</button></form>
                    @endif</td>
                @endcan
            </tr>
        @empty
            <tr><td colspan="8" class="suave">Sin movimientos en el período.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $movimientos->links() }}
@endsection
