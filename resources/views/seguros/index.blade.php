@extends('layouts.app')
@section('titulo', 'Seguros')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Seguros: altas y bajas</h1>
        <span class="suave">1) Descargá o imprimí el listado · 2) Mandalo a la aseguradora · 3) Marcá a todos juntos con la fecha.</span>
    </div>
    <div class="acciones">
        @can('config.aseguradoras')<a class="btn sec" href="{{ route('aseguradoras.index') }}">Aseguradoras y pólizas</a>@endcan
    </div>
</div>

<div class="pestanas">
    <a href="{{ route('seguros.index', ['ver' => 'altas', 'poliza' => $polizaId]) }}" class="{{ $tab === 'altas' ? 'activa' : '' }}">Altas pendientes @if ($cantAltas)<span class="num">{{ $cantAltas }}</span>@endif</a>
    <a href="{{ route('seguros.index', ['ver' => 'bajas', 'poliza' => $polizaId]) }}" class="{{ $tab === 'bajas' ? 'activa' : '' }}">Bajas pendientes @if ($cantBajas)<span class="num">{{ $cantBajas }}</span>@endif</a>
    <a href="{{ route('seguros.index', ['ver' => 'envios']) }}" class="{{ $tab === 'envios' ? 'activa' : '' }}">Listados enviados</a>
</div>

@if ($polizas->isEmpty())
    <div class="alerta aviso">Todavía no hay pólizas cargadas. Cargalas en Configuración → Aseguradoras, marcando qué actividades cubre cada una.</div>
@elseif ($polizas->every(fn ($p) => $p->actividades->isEmpty()))
    <div class="alerta aviso">Ninguna póliza tiene actividades marcadas: así el sistema no sabe a quién hay que asegurar.
        Marcalas en Configuración → Aseguradoras.</div>
@endif

@if ($tab !== 'envios')
    <form method="GET" class="filtros">
        <input type="hidden" name="ver" value="{{ $tab }}">
        <div><label>Póliza</label>
            <select name="poliza" onchange="this.form.submit()">
                <option value="">Todas</option>
                @foreach ($polizas as $p)<option value="{{ $p->id }}" @selected($polizaId === $p->id)>{{ $p->titulo() }}@unless ($p->activa) (inactiva)@endunless</option>@endforeach
            </select></div>
    </form>
@endif

{{-- ---------- ALTAS ---------- --}}
@if ($tab === 'altas')
    @if ($altas->isEmpty())
        <div class="panel"><p class="suave" style="margin:0">No hay altas pendientes: todos los jugadores activos están asegurados en las pólizas de sus actividades.</p></div>
    @else
        <form method="POST" action="{{ route('seguros.altas') }}" id="form-altas">
            @csrf
            <input type="hidden" name="poliza" value="{{ $polizaId }}">
            @foreach ($altas as $pid => $grupo)
                @php($pol = $grupo->first()->poliza)
                <div class="panel tabla-env" style="padding:0">
                    <h2 style="padding:12px 16px 0">
                        <span>{{ $pol->titulo() }} <span class="cartel aviso">{{ $grupo->count() }}</span></span>
                        <span class="acciones">
                            <a class="btn sec chico" href="{{ route('seguros.listado', ['tipo' => 'alta', 'poliza' => $pid]) }}" target="_blank">Ver / imprimir listado</a>
                            <a class="btn sec chico" href="{{ route('seguros.listado', ['tipo' => 'alta', 'poliza' => $pid, 'formato' => 'excel']) }}">Excel</a>
                        </span>
                    </h2>
                    <table>
                        <thead><tr>
                            <th style="width:30px"><input type="checkbox" data-todos="a{{ $pid }}" checked title="Marcar todos"></th>
                            <th>Jugador</th><th>DNI</th><th>Nacimiento</th><th>Actividad / Categoría</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($grupo as $f)
                            <tr>
                                <td><input type="checkbox" name="pares[]" value="{{ $f->jugador->id }}-{{ $pid }}" data-grupo="a{{ $pid }}" checked></td>
                                <td><a href="{{ route('jugadores.show', $f->jugador) }}">{{ $f->jugador->nombre_completo }}</a></td>
                                <td>{{ $f->jugador->dni }}</td>
                                <td>{{ fecha($f->jugador->fecha_nacimiento) }}</td>
                                <td>{{ $f->jugador->inscripciones->whereIn('actividad_id', $pol->actividades->pluck('id'))->map(fn ($i) => $i->descripcion())->implode(' / ') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <div class="barra-masiva">
                <div><label>Asegurados desde</label><input type="date" name="fecha" value="{{ now()->format('Y-m-d') }}" required></div>
                <div><button class="btn">Marcar <span data-contador="form-altas">{{ $cantAltas }}</span> como asegurados</button></div>
                <div class="ayuda" style="flex:1;min-width:220px">Hacelo después de mandar el listado a la aseguradora. Los que desmarques quedan pendientes.</div>
            </div>
        </form>
    @endif
@endif

{{-- ---------- BAJAS ---------- --}}
@if ($tab === 'bajas')
    @if ($bajas->isEmpty())
        <div class="panel"><p class="suave" style="margin:0">No hay bajas pendientes.</p></div>
    @else
        <p class="ayuda">Aparecen los asegurados que pasaron a "baja" en el club o que dejaron la actividad que cubre la póliza.</p>
        <form method="POST" action="{{ route('seguros.bajas') }}" id="form-bajas">
            @csrf
            <input type="hidden" name="poliza" value="{{ $polizaId }}">
            @foreach ($bajas as $pid => $grupo)
                @php($pol = $grupo->first()->poliza)
                <div class="panel tabla-env" style="padding:0">
                    <h2 style="padding:12px 16px 0">
                        <span>{{ $pol?->titulo() ?? 'Sin póliza asignada' }} <span class="cartel aviso">{{ $grupo->count() }}</span></span>
                        @if ($pid)
                            <span class="acciones">
                                <a class="btn sec chico" href="{{ route('seguros.listado', ['tipo' => 'baja', 'poliza' => $pid]) }}" target="_blank">Ver / imprimir listado</a>
                                <a class="btn sec chico" href="{{ route('seguros.listado', ['tipo' => 'baja', 'poliza' => $pid, 'formato' => 'excel']) }}">Excel</a>
                            </span>
                        @endif
                    </h2>
                    <table>
                        <thead><tr>
                            <th style="width:30px"><input type="checkbox" data-todos="b{{ $pid }}" checked title="Marcar todos"></th>
                            <th>Jugador</th><th>DNI</th><th>Asegurado desde</th><th>Motivo</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($grupo as $c)
                            <tr>
                                <td><input type="checkbox" name="coberturas[]" value="{{ $c->id }}" data-grupo="b{{ $pid }}" checked></td>
                                <td><a href="{{ route('jugadores.show', $c->jugador) }}">{{ $c->jugador->nombre_completo }}</a></td>
                                <td>{{ $c->jugador->dni }}</td>
                                <td>{{ fecha($c->alta) }}</td>
                                <td>{{ $c->motivo }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <div class="barra-masiva">
                <div><label>Fecha de baja</label><input type="date" name="fecha" value="{{ now()->format('Y-m-d') }}" required></div>
                <div><button class="btn peligro">Dar de baja a <span data-contador="form-bajas">{{ $cantBajas }}</span></button></div>
                <div class="ayuda" style="flex:1;min-width:220px">Quedan como "SEGURO DADO DE BAJA" con esta fecha. El historial no se borra.</div>
            </div>
        </form>
    @endif
@endif

{{-- ---------- ENVIADOS ---------- --}}
@if ($tab === 'envios')
    <div class="panel tabla-env" style="padding:0">
        <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Póliza</th><th class="num">Personas</th><th>Usuario</th><th></th></tr></thead>
            <tbody>
            @forelse ($envios as $e)
                <tr>
                    <td>{{ fecha($e->fecha) }}</td>
                    <td><span class="cartel {{ $e->tipo === 'baja' ? 'gris' : 'ok' }}">{{ $e->tipo === 'baja' ? 'Bajas' : 'Altas' }}</span></td>
                    <td>{{ $e->poliza?->titulo() ?? '—' }}</td>
                    <td class="num">{{ $e->cantidad }}</td>
                    <td>{{ $e->usuario?->name }}</td>
                    <td class="acciones">
                        <a class="btn sec chico" href="{{ route('seguros.listado', ['envio' => $e->id]) }}" target="_blank">Ver / imprimir</a>
                        <a class="btn sec chico" href="{{ route('seguros.listado', ['envio' => $e->id, 'formato' => 'excel']) }}">Excel</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="suave">Todavía no se marcaron altas ni bajas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $envios->links() }}
@endif
@endsection
