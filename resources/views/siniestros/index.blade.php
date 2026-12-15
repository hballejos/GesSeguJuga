@extends('layouts.app')
@section('titulo', 'Siniestros')

@section('contenido')
<div class="encabezado">
    <h1>Siniestros deportivos</h1>
    <div class="acciones"><a class="btn" href="{{ route('siniestros.create') }}">Nuevo siniestro</a></div>
</div>

<form method="GET" class="panel filtros">
    <div style="flex:1;min-width:200px"><label>Jugador</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido o DNI"></div>
    <div><label>Estado</label><select name="estado">
        <option value="abiertos" @selected($estado === 'abiertos')>Abiertos (sin cerrar)</option>
        @foreach (\App\Models\Siniestro::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($estado === $k)>{{ $v }}</option>@endforeach
        <option value="todos" @selected($estado === 'todos')>Todos</option>
    </select></div>
    <div><button class="btn">Filtrar</button></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Fecha</th><th>Jugador</th><th>Lesión / detalle</th><th>Aseguradora</th><th>Denuncia</th><th>Estado</th><th class="num">Gastos</th><th class="num">A reintegrar</th><th class="num">Reintegrado</th></tr></thead>
        <tbody>
        @forelse ($siniestros as $s)
            <tr>
                <td>{{ fecha($s->fecha) }}</td>
                <td><a href="{{ route('siniestros.show', $s) }}"><b>{{ $s->jugador->nombre_completo }}</b></a></td>
                <td>{{ \Illuminate\Support\Str::limit($s->detalle, 70) }}</td>
                <td>{{ $s->aseguradora?->nombre }} @if ($s->numero_siniestro)<div class="suave">N° {{ $s->numero_siniestro }}</div>@endif</td>
                <td>@if ($s->fecha_denuncia) {{ fecha($s->fecha_denuncia) }} @else <span class="cartel mal">sin denunciar</span> @endif</td>
                <td><span class="cartel {{ $s->estaAbierto() ? 'aviso' : 'gris' }}">{{ $s->estadoNombre() }}</span></td>
                <td class="num">{{ pesos($s->gastos_sum_monto ?? 0) }}</td>
                <td class="num">{{ pesos($s->reintegrable_sum ?? 0) }}</td>
                <td class="num">{{ pesos($s->monto_reintegrado) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="suave">No hay siniestros con ese filtro.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $siniestros->links() }}
@endsection
