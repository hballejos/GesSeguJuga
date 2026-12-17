@extends('layouts.app')
@section('titulo', 'Auditoría')

@section('contenido')
<div class="encabezado">
    <div><h1>Auditoría</h1><span class="suave">{{ $registros->total() }} registro(s) · lo que hizo cada usuario en el sistema. No se puede modificar ni borrar.</span></div>
    <div class="acciones"><a class="btn sec" href="{{ route('auditoria.exportar', request()->query()) }}">Exportar (Excel)</a></div>
</div>

<form method="GET" class="panel filtros">
    <div>
        <label>Usuario</label>
        <select name="usuario">
            <option value="">Todos</option>
            @foreach ($usuarios as $u)
                <option value="{{ $u->id }}" @selected(request('usuario') == $u->id)>{{ $u->name }}</option>
            @endforeach
            <option value="sin" @selected(request('usuario') === 'sin')>Sin usuario (sistema / ingresos fallidos)</option>
        </select>
    </div>
    <div>
        <label>Módulo</label>
        <select name="modulo">
            <option value="">Todos</option>
            @foreach ($modulos as $m)
                <option @selected(request('modulo') === $m)>{{ $m }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Acción</label>
        <select name="accion">
            <option value="">Todas</option>
            @foreach ($acciones as $k => $v)
                <option value="{{ $k }}" @selected(request('accion') === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div><label>Desde</label><input type="date" name="desde" value="{{ request('desde') }}"></div>
    <div><label>Hasta</label><input type="date" name="hasta" value="{{ request('hasta') }}"></div>
    <div style="flex:2;min-width:180px"><label>Texto</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido, DNI, N° de recibo…"></div>
    @if (request('jugador'))<input type="hidden" name="jugador" value="{{ request('jugador') }}">@endif
    <div><button class="btn">Filtrar</button> <a href="{{ route('auditoria.index') }}" class="btn sec">Limpiar</a></div>
</form>
@if (request('jugador'))
    <p class="ayuda">Mostrando solo lo relacionado con un jugador. <a href="{{ route('auditoria.index', request()->except('jugador', 'page')) }}">Ver todo</a></p>
@endif

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th style="width:140px">Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Detalle</th><th></th></tr></thead>
        <tbody>
        @forelse ($registros as $r)
            <tr>
                <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $r->usuario ?? '—' }}</td>
                <td>{{ $r->modulo }}</td>
                <td><span class="cartel {{ in_array($r->accion, ['eliminar', 'anulacion', 'ingreso_fallido', 'restauracion', 'limpieza'], true) ? 'mal' : (in_array($r->accion, ['crear', 'alta_periodo', 'ingreso'], true) ? 'ok' : 'gris') }}">{{ $r->accionNombre() }}</span></td>
                <td>{{ $r->descripcion }}
                    @if ($r->cambios)<div class="suave" style="font-size:.85em">{{ \Illuminate\Support\Str::limit(\App\Http\Controllers\AuditoriaController::cambiosTexto($r->cambios), 160) }}</div>@endif</td>
                <td><a class="btn sec chico" href="{{ route('auditoria.show', $r) }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">No hay registros con esos filtros.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $registros->links() }}
@endsection
