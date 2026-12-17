@extends('layouts.app')
@section('titulo', 'Jugadores')

@section('contenido')
<div class="encabezado">
    <div><h1>Jugadores del período</h1><span class="suave">{{ $jugadores->total() }} resultado(s) ·
        <a href="{{ route('jugadores.historicos') }}">{{ $historicos }} en históricos</a></span></div>
    <div class="acciones">
        <a class="btn sec" href="{{ route('jugadores.ficha-alta') }}" target="_blank" title="Ficha en blanco para que completen los padres o tutores">Ficha de alta para imprimir</a>
        @can('jugadores.exportar')<a class="btn sec" href="{{ route('jugadores.exportar', request()->query()) }}" title="Descarga los jugadores del filtro actual">Exportar (Excel)</a>@endcan
        @can('jugadores.editar')<a class="btn" href="{{ route('jugadores.create') }}">Nuevo jugador</a>@endcan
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
            <option value="falta" @selected(request('seguro') === 'falta')>Con alta pendiente</option>
            <option value="baja" @selected(request('seguro') === 'baja')>Seguro dado de baja</option>
        </select>
    </div>
    <div>
        <label>Cuota</label>
        <select name="deuda">
            <option value="">Todos</option>
            <option value="si" @selected(request('deuda') === 'si')>Con deuda</option>
        </select>
    </div>
    <div><button class="btn">Filtrar</button> <a href="{{ route('jugadores.index') }}" class="btn sec">Limpiar</a></div>
</form>

@can('jugadores.editar')
<form method="POST" action="{{ route('jugadores.periodo.historicos') }}" id="form-historicos" class="panel filtros" data-confirmar="¿Pasar a históricos a los jugadores tildados? Dejan de figurar en el período, se cierran sus actividades y, si tienen seguro, quedan en Seguros → Bajas pendientes.">
    @csrf
    <div style="flex:2;min-width:220px"><label>Con los tildados</label>
        <input type="text" name="motivo" maxlength="160" placeholder="Motivo (opcional): dejó de venir, se mudó, terminó la temporada…"></div>
    <div><label>Fecha</label><input type="date" name="fecha" value="{{ now()->toDateString() }}"></div>
    <div><button class="btn sec">Pasar a históricos</button></div>
</form>
@endcan

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead>
        <tr>@can('jugadores.editar')<th style="width:30px"><input type="checkbox" data-todos="act" title="Marcar todos"></th>@endcan<th>Jugador</th><th>DNI</th><th>Actividad / categoría</th><th>Seguro</th><th class="num">Deuda</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($jugadores as $j)
            <tr>
                @can('jugadores.editar')<td><input type="checkbox" name="ids[]" value="{{ $j->id }}" form="form-historicos" data-grupo="act"></td>@endcan
                <td>
                    <a href="{{ route('jugadores.show', $j) }}"><b>{{ $j->apellido }}</b>, {{ $j->nombre }}</a>
                    @if ($j->exento) <span class="cartel azul">exento</span> @endif
                </td>
                <td>{{ $j->dni }}</td>
                <td>
                    @foreach ($j->inscripciones as $i)
                        <div>{{ $i->descripcion() }}</div>
                    @endforeach
                </td>
                <td>@include('partials.seguro', ['s' => $j->resumenSeguro()])</td>
                <td class="num">
                    @if ($j->deuda > 0)
                        <span style="color:var(--mal);font-weight:700">{{ pesos($j->deuda) }}</span>
                    @else
                        <span class="suave">al día</span>
                    @endif
                </td>
                <td class="num">@can('cuotas.cobrar')<a class="btn sec chico" href="{{ route('pagos.create', $j) }}">Cobrar</a>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="7" class="suave">No hay jugadores dados de alta en el período con esos filtros.
                @if ($historicos) Buscalos en <a href="{{ route('jugadores.historicos', ['q' => request('q')]) }}">Jugadores históricos</a> para darlos de alta. @endif</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $jugadores->links() }}

@can('jugadores.inicio_periodo')
<details class="panel" style="margin-top:16px">
    <summary><b>Inicio de período: pasar a TODOS a históricos</b></summary>
    <p class="ayuda">Para empezar un período nuevo desde cero: todos los jugadores de esta lista pasan a <b>Jugadores históricos</b> (no se borra nada:
        datos, tutores, cuotas, recibos, seguros y siniestros quedan guardados). Después, desde históricos, tildás a los que juegan y los das de alta en el período.<br>
        Antes de hacerlo, el sistema guarda una copia de seguridad completa. Los que tengan seguro quedan en <b>Seguros → Bajas pendientes</b> hasta que
        los vuelvas a dar de alta (al reactivarlos, salen de esa lista solos).</p>
    <form method="POST" action="{{ route('jugadores.periodo.todos') }}" class="filtros" data-confirmar="¿Pasar a TODOS los jugadores activos a históricos? Se hace una copia de seguridad antes.">
        @csrf
        <div style="flex:2;min-width:200px"><label>Motivo</label><input type="text" name="motivo" maxlength="160" value="Inicio de período {{ now()->year + (now()->month >= 11 ? 1 : 0) }}"></div>
        <div><label>Fecha</label><input type="date" name="fecha" value="{{ now()->toDateString() }}" required></div>
        <div><label>Escribí HISTORICOS para confirmar</label><input type="text" name="confirmacion" autocomplete="off" required></div>
        <div><button class="btn peligro">Pasar todos a históricos</button></div>
    </form>
</details>
@endcan
@endsection
