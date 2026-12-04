@extends('layouts.app')
@section('titulo', 'Actividades y categorías')

@section('contenido')
<div class="encabezado"><h1>Actividades y categorías</h1></div>

<div class="panel">
    <h2>Nueva actividad</h2>
    <form method="POST" action="{{ route('actividades.store') }}" class="filtros">
        @csrf
        <div style="flex:1"><label>Nombre</label><input type="text" name="nombre" placeholder="Ej.: Vóley" required></div>
        <div><button class="btn">Agregar</button></div>
    </form>
</div>

@foreach ($actividades as $a)
    <div class="panel">
        <h2>
            <span>{{ $a->nombre }} @unless ($a->activa) <span class="cartel gris">inactiva</span> @endunless
                <small class="suave">· {{ $a->inscripciones_count }} jugador(es)</small></span>
        </h2>
        <details>
            <summary>Editar actividad</summary>
            <form method="POST" action="{{ route('actividades.update', $a) }}" class="filtros">
                @csrf @method('PUT')
                <div style="flex:1"><label>Nombre</label><input type="text" name="nombre" value="{{ $a->nombre }}" required></div>
                <div><label class="check"><input type="checkbox" name="activa" value="1" @checked($a->activa)> Activa</label></div>
                <div><button class="btn chico">Guardar</button></div>
            </form>
            <form method="POST" action="{{ route('actividades.destroy', $a) }}" data-confirmar="¿Eliminar la actividad {{ $a->nombre }}?">
                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar actividad</button>
            </form>
        </details>

        <h3 style="margin-top:12px">Categorías</h3>
        @if ($a->categorias->isEmpty())
            <p class="suave">Sin categorías.</p>
        @else
            <div class="tabla-env"><table>
                <thead><tr><th>Categoría</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @foreach ($a->categorias as $c)
                    <tr>
                        <td colspan="2">
                            <form method="POST" action="{{ route('categorias.update', $c) }}" class="acciones">
                                @csrf @method('PUT')
                                <input type="text" name="nombre" value="{{ $c->nombre }}" style="max-width:260px" required>
                                <label class="check"><input type="checkbox" name="activa" value="1" @checked($c->activa)> Activa</label>
                                <button class="btn sec chico">Guardar</button>
                            </form>
                        </td>
                        <td class="num">
                            <form method="POST" action="{{ route('categorias.destroy', $c) }}" data-confirmar="¿Eliminar la categoría {{ $c->nombre }}?">
                                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
        <form method="POST" action="{{ route('categorias.store', $a) }}" style="margin-top:10px">
            @csrf
            <label>Agregar categorías (una por línea o separadas por coma)</label>
            <textarea name="nombres" style="min-height:60px" placeholder="Sub 10&#10;Sub 12&#10;Primera"></textarea>
            <button class="btn chico" style="margin-top:6px">Agregar categorías</button>
        </form>
    </div>
@endforeach
@endsection
