@extends('layouts.app')
@section('titulo', 'Recibos')

@section('contenido')
<div class="encabezado"><h1>Recibos emitidos</h1></div>

<form method="GET" class="panel filtros">
    <div><label>Desde</label><input type="date" name="desde" value="{{ $desde }}"></div>
    <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta }}"></div>
    <div><label>Medio</label><select name="medio"><option value="">Todos</option>
        @foreach (\App\Models\Pago::MEDIOS as $k => $v)<option value="{{ $k }}" @selected(request('medio') === $k)>{{ $v }}</option>@endforeach
    </select></div>
    <div style="flex:1;min-width:180px"><label>Jugador</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido o DNI"></div>
    <div><button class="btn">Filtrar</button></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>N°</th><th>Fecha</th><th>Jugador</th><th>Medio</th><th>Referencia</th><th class="num">Monto</th><th>Cobró</th></tr></thead>
        <tbody>
        @forelse ($pagos as $p)
            <tr class="{{ $p->anulado ? 'anulado' : '' }}">
                <td><a href="{{ route('pagos.show', $p) }}">{{ $p->numeroFormateado() }}</a></td>
                <td>{{ fecha($p->fecha) }}</td>
                <td>{{ $p->jugador->nombre_completo }}</td>
                <td>{{ \App\Models\Pago::MEDIOS[$p->medio] ?? $p->medio }}</td>
                <td>{{ $p->referencia }} @if ($p->adjuntos_count) <a href="{{ route('pagos.show', $p) }}" title="Tiene comprobante adjunto">📎</a> @elseif ($p->medio === 'transferencia') <span class="cartel aviso">sin comprobante</span> @endif</td>
                <td class="num">{{ pesos($p->monto) }}</td>
                <td>{{ $p->usuario?->name }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="suave">No hay recibos en ese período.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $pagos->links() }}
@endsection
