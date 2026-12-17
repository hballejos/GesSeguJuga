@extends('layouts.app')
@section('titulo', 'Jugadores históricos')

@section('contenido')
<div class="encabezado">
    <div><h1>Jugadores históricos</h1>
        <span class="suave">{{ $jugadores->total() }} resultado(s) · todos los que no están dados de alta en el período, con sus datos y su historial ·
            <a href="{{ route('jugadores.index') }}">{{ $activos }} en el período</a></span></div>
    <div class="acciones">
        @can('jugadores.exportar')<a class="btn sec" href="{{ route('jugadores.exportar', request()->query() + ['estado' => 'baja']) }}">Exportar (Excel)</a>@endcan
        @can('jugadores.editar')<a class="btn" href="{{ route('jugadores.create') }}">Nuevo jugador</a>@endcan
    </div>
</div>

<form method="GET" class="panel filtros">
    <div style="flex:2;min-width:200px">
        <label>Buscar</label>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido, nombre o DNI" autofocus>
    </div>
    <div>
        <label>Hizo la actividad</label>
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
        <label>Año de nacimiento</label>
        <input type="number" name="nacidos" value="{{ request('nacidos') }}" min="1950" max="{{ now()->year }}" placeholder="ej. 2012" style="width:110px">
    </div>
    <div><button class="btn">Filtrar</button> <a href="{{ route('jugadores.historicos') }}" class="btn sec">Limpiar</a></div>
</form>

@can('jugadores.editar')
<form method="POST" action="{{ route('jugadores.periodo.alta') }}" id="form-alta" class="panel">
    @csrf
    <h2 style="margin-top:0">Dar de alta en el período a los tildados</h2>
    @include('jugadores._alta_periodo', ['sufijo' => 'alta'])
    <button class="btn">Dar de alta en el período</button>
</form>
@endcan

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead>
        <tr>
            @can('jugadores.editar')<th style="width:30px"><input type="checkbox" data-todos="hist" title="Marcar todos"></th>@endcan
            <th>Jugador</th><th>DNI</th><th>Nacimiento</th><th>Última actividad</th><th>Períodos en el club</th><th class="num">Siniestros</th><th class="num">Deuda</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($jugadores as $j)
            @php($ultima = $j->inscripciones->first())
            <tr>
                @can('jugadores.editar')<td><input type="checkbox" name="ids[]" value="{{ $j->id }}" form="form-alta" data-grupo="hist"></td>@endcan
                <td><a href="{{ route('jugadores.show', $j) }}"><b>{{ $j->apellido }}</b>, {{ $j->nombre }}</a></td>
                <td>{{ $j->dni }}</td>
                <td>@if ($j->fecha_nacimiento){{ fecha($j->fecha_nacimiento) }} <span class="suave">({{ $j->edad() }})</span>@endif</td>
                <td>{{ $ultima?->descripcion() ?: '—' }}</td>
                <td class="suave">
                    @forelse ($j->periodos->take(3) as $p)
                        <div>{{ fecha($p->alta) }} → {{ $p->baja ? fecha($p->baja) : 'hoy' }}</div>
                    @empty
                        —
                    @endforelse
                    @if ($j->periodos->count() > 3)<div>y {{ $j->periodos->count() - 3 }} más</div>@endif
                </td>
                <td class="num">@if ($j->siniestros_count)<span class="cartel aviso">{{ $j->siniestros_count }}</span>@else<span class="suave">—</span>@endif</td>
                <td class="num">@if ($j->deuda > 0)<span style="color:var(--mal);font-weight:700">{{ pesos($j->deuda) }}</span>@else<span class="suave">—</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="suave">No hay jugadores históricos con esos filtros.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $jugadores->links() }}
@endsection
