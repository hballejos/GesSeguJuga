@extends('layouts.app')
@section('titulo', 'Aseguradoras')

@section('contenido')
<div class="encabezado"><h1>Compañías aseguradoras</h1></div>

<div class="panel">
    <h2>Nueva aseguradora</h2>
    <form method="POST" action="{{ route('aseguradoras.store') }}">
        @csrf
        <div class="fila">
            <div class="campo"><label>Nombre *</label><input type="text" name="nombre" required></div>
            <div class="campo"><label>Teléfono</label><input type="text" name="telefono"></div>
            <div class="campo"><label>Email</label><input type="email" name="email"></div>
            <div class="campo"><label>Contacto / productor</label><input type="text" name="contacto"></div>
        </div>
        <div class="campo"><label>Notas</label><input type="text" name="notas" placeholder="Plazo de denuncia, documentación que piden, etc."></div>
        <button class="btn">Agregar</button>
    </form>
</div>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Aseguradora</th><th>Contacto</th><th class="num">Pólizas vigentes</th><th></th></tr></thead>
        <tbody>
        @forelse ($aseguradoras as $a)
            <tr>
                <td><b>{{ $a->nombre }}</b> @unless ($a->activa) <span class="cartel gris">inactiva</span> @endunless
                    @if ($a->notas)<div class="suave">{{ $a->notas }}</div>@endif</td>
                <td>{{ $a->contacto }} {{ $a->telefono }} {{ $a->email }}</td>
                <td class="num">{{ $a->vigentes_count }}</td>
                <td style="min-width:300px">
                    <details>
                        <summary>Editar</summary>
                        <form method="POST" action="{{ route('aseguradoras.update', $a) }}">
                            @csrf @method('PUT')
                            <div class="campo"><label>Nombre</label><input type="text" name="nombre" value="{{ $a->nombre }}" required></div>
                            <div class="campo"><label>Teléfono</label><input type="text" name="telefono" value="{{ $a->telefono }}"></div>
                            <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $a->email }}"></div>
                            <div class="campo"><label>Contacto</label><input type="text" name="contacto" value="{{ $a->contacto }}"></div>
                            <div class="campo"><label>Notas</label><textarea name="notas">{{ $a->notas }}</textarea></div>
                            <label class="check"><input type="checkbox" name="activa" value="1" @checked($a->activa)> Activa</label>
                            <button class="btn chico" style="margin-top:6px">Guardar</button>
                        </form>
                        <form method="POST" action="{{ route('aseguradoras.destroy', $a) }}" data-confirmar="¿Eliminar {{ $a->nombre }}?" style="margin-top:6px">
                            @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="suave">Todavía no hay aseguradoras.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
