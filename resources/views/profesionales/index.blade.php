@extends('layouts.app')
@section('titulo', 'Profesionales')

@section('contenido')
<div class="encabezado">
    <div><h1>Profesionales</h1><span class="suave">Médicos, kinesiólogos y centros que atienden a los jugadores lesionados</span></div>
</div>

<datalist id="especialidades">@foreach ($especialidades as $e)<option value="{{ $e }}">@endforeach</datalist>

<details class="panel" @if ($profesionales->isEmpty()) open @endif style="padding:0 16px">
    <summary style="padding:14px 0">+ Nuevo profesional</summary>
    <form method="POST" action="{{ route('profesionales.store') }}" style="padding-bottom:14px">
        @csrf
        <div class="fila">
            <div class="campo"><label>Apellido / nombre del centro *</label><input type="text" name="apellido" value="{{ old('apellido') }}" required></div>
            <div class="campo"><label>Nombre</label><input type="text" name="nombre" value="{{ old('nombre') }}"></div>
            <div class="campo"><label>Especialidad *</label><input type="text" name="especialidad" list="especialidades" value="{{ old('especialidad') }}" placeholder="Kinesiólogo" required></div>
            <div class="campo"><label>Matrícula</label><input type="text" name="matricula" value="{{ old('matricula') }}"></div>
            <div class="campo"><label>Teléfono / celular</label><input type="tel" name="telefono" value="{{ old('telefono') }}"></div>
            <div class="campo"><label>Email</label><input type="email" name="email" value="{{ old('email') }}"></div>
        </div>
        <div class="campo"><label>Lugar de atención</label><input type="text" name="lugar_atencion" value="{{ old('lugar_atencion') }}" placeholder="Consultorio, clínica, dirección"></div>
        <div class="campo"><label>Notas</label><input type="text" name="notas" value="{{ old('notas') }}" placeholder="Días y horarios, si atiende por la aseguradora, etc."></div>
        <button class="btn">Agregar</button>
    </form>
</details>

<form method="GET" class="panel filtros">
    <div style="flex:1;min-width:200px"><label>Buscar</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Apellido, lugar o matrícula"></div>
    <div><label>Especialidad</label><select name="especialidad"><option value="">Todas</option>
        @foreach ($especialidades as $e)<option @selected(request('especialidad') === $e)>{{ $e }}</option>@endforeach
    </select></div>
    <div><label>Mostrar</label><select name="estado">
        <option value="activos" @selected(request('estado', 'activos') === 'activos')>Activos</option>
        <option value="todos" @selected(request('estado') === 'todos')>Todos</option>
    </select></div>
    <div><button class="btn">Filtrar</button></div>
</form>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Profesional</th><th>Especialidad</th><th>Contacto</th><th>Lugar</th><th class="num">Atenciones</th><th></th></tr></thead>
        <tbody>
        @forelse ($profesionales as $p)
            <tr>
                <td><b>{{ $p->nombre_completo }}</b> @unless ($p->activo)<span class="cartel gris">inactivo</span>@endunless
                    @if ($p->matricula)<div class="suave">Mat. {{ $p->matricula }}</div>@endif
                    @if ($p->notas)<div class="suave">{{ $p->notas }}</div>@endif</td>
                <td><span class="cartel azul">{{ $p->especialidad }}</span></td>
                <td>
                    @if ($p->telefono)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $p->telefono) }}">{{ $p->telefono }}</a>
                        @if (wa_numero($p->telefono)) · <a href="https://wa.me/{{ wa_numero($p->telefono) }}" target="_blank">WhatsApp</a> @endif
                    @endif
                    @if ($p->email)<div>{{ $p->email }}</div>@endif
                </td>
                <td>{{ $p->lugar_atencion }}</td>
                <td class="num">{{ $p->atenciones_count }}</td>
                <td style="min-width:260px">
                    <details>
                        <summary>Editar</summary>
                        <form method="POST" action="{{ route('profesionales.update', $p) }}">
                            @csrf @method('PUT')
                            <div class="campo"><label>Apellido / centro</label><input type="text" name="apellido" value="{{ $p->apellido }}" required></div>
                            <div class="campo"><label>Nombre</label><input type="text" name="nombre" value="{{ $p->nombre }}"></div>
                            <div class="campo"><label>Especialidad</label><input type="text" name="especialidad" list="especialidades" value="{{ $p->especialidad }}" required></div>
                            <div class="campo"><label>Matrícula</label><input type="text" name="matricula" value="{{ $p->matricula }}"></div>
                            <div class="campo"><label>Teléfono</label><input type="tel" name="telefono" value="{{ $p->telefono }}"></div>
                            <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $p->email }}"></div>
                            <div class="campo"><label>Lugar de atención</label><input type="text" name="lugar_atencion" value="{{ $p->lugar_atencion }}"></div>
                            <div class="campo"><label>Notas</label><textarea name="notas">{{ $p->notas }}</textarea></div>
                            <label class="check"><input type="checkbox" name="activo" value="1" @checked($p->activo)> Activo</label>
                            <button class="btn chico" style="margin-top:6px">Guardar</button>
                        </form>
                        @can('profesionales.gestionar')
                            <form method="POST" action="{{ route('profesionales.destroy', $p) }}" data-confirmar="¿Eliminar a {{ $p->nombre_completo }}?" style="margin-top:6px">
                                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                            </form>
                        @endcan
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="suave">Todavía no hay profesionales cargados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
