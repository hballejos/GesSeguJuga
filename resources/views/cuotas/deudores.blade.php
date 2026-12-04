@extends('layouts.app')
@section('titulo', 'Deudores')

@section('contenido')
<div class="encabezado">
    <div><h1>Deudores</h1><span class="suave">{{ $jugadores->total() }} jugador(es) · deuda total {{ pesos($totalDeuda) }}</span></div>
</div>

<form method="GET" class="panel filtros">
    <div style="flex:1;min-width:200px"><label>Buscar</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido, nombre o DNI"></div>
    <div><label>Actividad</label>
        <select name="actividad"><option value="">Todas</option>
            @foreach ($actividades as $a)<option value="{{ $a->id }}" @selected(request('actividad') == $a->id)>{{ $a->nombre }}</option>@endforeach
        </select></div>
    <div><label>Cuotas adeudadas</label>
        <select name="minimo"><option value="">1 o más</option>
            @foreach ([2, 3, 6] as $n)<option value="{{ $n }}" @selected(request('minimo') == $n)>{{ $n }} o más</option>@endforeach
        </select></div>
    <div><button class="btn">Filtrar</button></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Jugador</th><th>Debe desde</th><th class="num">Cuotas</th><th class="num">Deuda</th><th>Avisar</th><th></th></tr></thead>
        <tbody>
        @forelse ($jugadores as $j)
            @php($contacto = $j->contactoCobro())
            <tr>
                <td><a href="{{ route('jugadores.show', $j) }}"><b>{{ $j->apellido }}</b>, {{ $j->nombre }}</a><div class="suave">DNI {{ $j->dni }}</div></td>
                <td>{{ periodo_texto($j->desde) }}</td>
                <td class="num">{{ $j->cant_cuotas }}</td>
                <td class="num" style="color:var(--mal);font-weight:700">{{ pesos($j->deuda) }}</td>
                <td>
                    @if ($contacto && wa_numero($contacto->telefono))
                        <a class="btn wsp chico" target="_blank" href="{{ wa_link($contacto->telefono, plantilla(cfg('mensaje_deuda', ''), ['tutor' => $contacto->nombre, 'jugador' => $j->nombre.' '.$j->apellido, 'monto' => pesos($j->deuda), 'cuotas' => $j->cant_cuotas.' cuota(s) desde '.periodo_texto($j->desde)])) }}">WhatsApp {{ $contacto->nombre }}</a>
                    @else
                        <span class="suave">sin celular</span>
                    @endif
                </td>
                <td class="num"><a class="btn sec chico" href="{{ route('pagos.create', $j) }}">Cobrar</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">No hay deudores. 🎉</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $jugadores->links() }}
@endsection
