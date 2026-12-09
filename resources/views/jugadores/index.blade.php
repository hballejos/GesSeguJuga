@extends('layouts.app')
@section('titulo', 'Jugadores')

@section('contenido')
<div class="encabezado">
    <div><h1>Jugadores</h1><span class="suave">{{ $jugadores->total() }} resultado(s)</span></div>
    <div class="acciones">
        <a class="btn sec" href="{{ route('jugadores.exportar', request()->query()) }}" title="Descarga los jugadores del filtro actual, con los datos que pide la aseguradora">Exportar para el seguro (Excel)</a>
        <a class="btn" href="{{ route('jugadores.create') }}">Nuevo jugador</a>
    </div>
</div>

<form method="GET" class="panel filtros">
    <div style="flex:2;min-width:200px">
        <label>Buscar</label>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido, nombre o DNI">
    </div>
    <div>
        <label>Actividad</label>
        <select name="actividad" data-actividad="f">
            <option value="">Todas</option>
            @foreach ($actividades as $a)
                <option value="{{ $a->id }}" @selected(request('actividad') == $a->id)>{{ $a->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Categoría</label>
        <select name="categoria" data-categorias="f">
            <option value="">Todas</option>
            @foreach ($actividades as $a)
                @foreach ($a->categorias as $c)
                    <option value="{{ $c->id }}" data-act="{{ $a->id }}" @selected(request('categoria') == $c->id)>{{ $c->nombre }}</option>
                @endforeach
            @endforeach
        </select>
    </div>
    <div>
        <label>Seguro</label>
        <select name="seguro">
            <option value="">Todos</option>
            <option value="con" @selected(request('seguro') === 'con')>Con seguro</option>
            <option value="sin" @selected(request('seguro') === 'sin')>Sin seguro</option>
        </select>
    </div>
    <div>
        <label>Cuota</label>
        <select name="deuda">
            <option value="">Todos</option>
            <option value="si" @selected(request('deuda') === 'si')>Con deuda</option>
        </select>
    </div>
    <div>
        <label>Estado</label>
        <select name="estado">
            <option value="activo" @selected($estado === 'activo')>Activos</option>
            <option value="baja" @selected($estado === 'baja')>De baja</option>
            <option value="todos" @selected($estado === 'todos')>Todos</option>
        </select>
    </div>
    <div><button class="btn">Filtrar</button> <a href="{{ route('jugadores.index') }}" class="btn sec">Limpiar</a></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead>
        <tr><th>Jugador</th><th>DNI</th><th>Actividad / categoría</th><th>Seguro</th><th class="num">Deuda</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($jugadores as $j)
            <tr>
                <td>
                    <a href="{{ route('jugadores.show', $j) }}"><b>{{ $j->apellido }}</b>, {{ $j->nombre }}</a>
                    @if ($j->estado === 'baja') <span class="cartel gris">baja</span> @endif
                    @if ($j->exento) <span class="cartel azul">exento</span> @endif
                </td>
                <td>{{ $j->dni }}</td>
                <td>
                    @foreach ($j->inscripciones as $i)
                        <div>{{ $i->descripcion() }}</div>
                    @endforeach
                </td>
                <td>@include('partials.seguro', ['tiene' => $j->polizas_vigentes > 0])</td>
                <td class="num">
                    @if ($j->deuda > 0)
                        <span style="color:var(--mal);font-weight:700">{{ pesos($j->deuda) }}</span>
                    @else
                        <span class="suave">al día</span>
                    @endif
                </td>
                <td class="num"><a class="btn sec chico" href="{{ route('pagos.create', $j) }}">Cobrar</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">No hay jugadores con esos filtros.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $jugadores->links() }}
@endsection
