@extends('layouts.app')
@php($nuevo = ! $jugador->exists)
@section('titulo', $nuevo ? 'Nuevo jugador' : 'Editar jugador')

@section('contenido')
<div class="encabezado">
    <h1>{{ $nuevo ? 'Nuevo jugador' : 'Editar: '.$jugador->nombre_completo }}</h1>
    <div class="acciones">
        @if ($nuevo)<a class="btn sec" href="{{ route('jugadores.ficha-alta') }}" target="_blank">Ficha de alta en blanco</a>@endif
        <a class="btn sec" href="{{ $nuevo ? route('jugadores.index') : route('jugadores.show', $jugador) }}">Volver</a>
    </div>
</div>

<form method="POST" action="{{ $nuevo ? route('jugadores.store') : route('jugadores.update', $jugador) }}">
    @csrf
    @unless ($nuevo) @method('PUT') @endunless

    <div class="panel">
        <h2>Datos del jugador</h2>
        <div class="fila">
            <div class="campo"><label>Apellido *</label><input type="text" name="apellido" value="{{ old('apellido', $jugador->apellido) }}" required></div>
            <div class="campo"><label>Nombre *</label><input type="text" name="nombre" value="{{ old('nombre', $jugador->nombre) }}" required></div>
            <div class="campo"><label>DNI *</label><input type="text" inputmode="numeric" name="dni" value="{{ old('dni', $jugador->dni) }}" required></div>
            <div class="campo"><label>Fecha de nacimiento</label><input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $jugador->fecha_nacimiento?->format('Y-m-d')) }}">
                <div class="ayuda">Se usa para calcular la cuota por edad.</div></div>
            <div class="campo"><label>Sexo</label>
                <select name="sexo">
                    <option value="">—</option>
                    @foreach (['F' => 'Femenino', 'M' => 'Masculino', 'X' => 'X'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('sexo', $jugador->sexo) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="fila">
            <div class="campo" style="grid-column:span 2"><label>Dirección</label><input type="text" name="direccion" value="{{ old('direccion', $jugador->direccion) }}"></div>
            <div class="campo"><label>Localidad</label><input type="text" name="localidad" value="{{ old('localidad', $jugador->localidad) }}"></div>
            <div class="campo"><label>Cód. postal</label><input type="text" name="codigo_postal" value="{{ old('codigo_postal', $jugador->codigo_postal) }}" maxlength="10" placeholder="{{ cfg('club_cp') }}"></div>
            <div class="campo"><label>Provincia</label><input type="text" name="provincia" value="{{ old('provincia', $jugador->provincia) }}" maxlength="60" placeholder="{{ cfg('club_provincia') }}"></div>
            <div class="campo"><label>Celular del jugador</label><input type="tel" name="telefono" value="{{ old('telefono', $jugador->telefono) }}" placeholder="2914123456"></div>
            <div class="campo"><label>Email del jugador</label><input type="email" name="email" value="{{ old('email', $jugador->email) }}"></div>
        </div>
        <div class="campo"><label>Detalles / observaciones</label>
            <textarea name="detalles" placeholder="Alergias, datos a tener en cuenta, autorizaciones...">{{ old('detalles', $jugador->detalles) }}</textarea></div>
        <div class="fila">
            <div class="campo"><label>Estado</label>
                <select name="estado">
                    <option value="activo" @selected(old('estado', $jugador->estado) === 'activo')>Activo</option>
                    <option value="baja" @selected(old('estado', $jugador->estado) === 'baja')>Baja</option>
                </select>
            </div>
            <div class="campo"><label>Descuento en la cuota (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="descuento_pct" value="{{ old('descuento_pct', $jugador->descuento_pct ?? 0) }}">
                <div class="ayuda">Hermanos, becas parciales, etc.</div></div>
            <div class="campo"><label>&nbsp;</label>
                <label class="check"><input type="checkbox" name="exento" value="1" @checked(old('exento', $jugador->exento))> No paga cuota (exento / becado)</label></div>
        </div>
    </div>

    @if ($nuevo)
        <div class="panel">
            <h2>Padre / Madre / Tutor</h2>
            <p class="ayuda" style="margin-top:-6px">Si el tutor ya está cargado (por un hermano) con el mismo celular o DNI, se reutiliza. Podés agregar más después.
                El celular va con código de área, sin 0 ni 15 (ej.: 2914123456), para poder mandar WhatsApp.</p>
            @foreach ([0, 1] as $n)
                <fieldset>
                    <legend>Tutor {{ $n + 1 }} @if ($n === 0)<small class="suave">(recibe los recibos)</small>@endif</legend>
                    <div class="fila">
                        <div class="campo"><label>Relación</label>
                            <select name="tutores[{{ $n }}][relacion]">
                                @foreach (\App\Models\Tutor::RELACIONES as $rel)
                                    <option @selected(old("tutores.$n.relacion", $n === 0 ? 'Madre' : 'Padre') === $rel)>{{ $rel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo"><label>Nombre</label><input type="text" name="tutores[{{ $n }}][nombre]" value="{{ old("tutores.$n.nombre") }}"></div>
                        <div class="campo"><label>Apellido</label><input type="text" name="tutores[{{ $n }}][apellido]" value="{{ old("tutores.$n.apellido") }}"></div>
                        <div class="campo"><label>Celular</label><input type="tel" name="tutores[{{ $n }}][telefono]" value="{{ old("tutores.$n.telefono") }}" placeholder="2914123456"></div>
                        <div class="campo"><label>Email</label><input type="email" name="tutores[{{ $n }}][email]" value="{{ old("tutores.$n.email") }}"></div>
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="grilla g2">
            <div class="panel">
                <h2>Actividad</h2>
                <div class="campo"><label>Actividad</label>
                    <select name="actividad_id" data-actividad="nuevo">
                        <option value="">— Sin actividad por ahora —</option>
                        @foreach ($actividades as $a)
                            <option value="{{ $a->id }}" @selected(old('actividad_id') == $a->id)>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo"><label>Categoría</label>
                    <select name="categoria_id" data-categorias="nuevo">
                        <option value="">—</option>
                        @foreach ($actividades as $a)
                            @foreach ($a->categorias as $c)
                                <option value="{{ $c->id }}" data-act="{{ $a->id }}" @selected(old('categoria_id') == $c->id)>{{ $c->nombre }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <p class="ayuda">Si practica más de una actividad, agregala desde la ficha del jugador.</p>
            </div>
            <div class="panel">
                <h2>Seguro</h2>
                <p class="ayuda" style="margin-top:0">Al guardar, el jugador queda en <b>Seguros → Altas pendientes</b> de las pólizas que cubren su actividad,
                    para mandarlo a la aseguradora con el resto.</p>
                <div class="campo"><label>¿Ya está asegurado? Asegurado desde</label>
                    <input type="date" name="asegurado_desde" value="{{ old('asegurado_desde') }}">
                    <div class="ayuda">Completalo solo si ya lo diste de alta en la aseguradora. Queda asegurado en las pólizas de su actividad.</div>
                </div>
            </div>
        </div>
    @endif

    <button class="btn">Guardar</button>
</form>

@if ($jugador->exists)
    <div class="panel" style="margin-top:16px">
        <h2>Documentos</h2>
        <p class="ayuda" style="margin-top:0">Ficha de alta firmada, DNI, carnet, apto médico, autorizaciones (PDF o fotos).</p>
        @include('partials.adjuntos', ['adjuntos' => $jugador->adjuntos])
        @include('partials.subir', ['tipo' => 'jugador', 'id' => $jugador->id, 'tipoDefecto' => 'Ficha de alta', 'tipos' => \App\Models\Adjunto::TIPOS_JUGADOR])
    </div>
@endif
@endsection
