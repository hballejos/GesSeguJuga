@extends('layouts.app')
@section('titulo', 'Tipos de ingreso y egreso')

@section('contenido')
<div class="encabezado"><h1>Tipos de ingreso y egreso</h1></div>

<div class="panel">
    <h2>Nuevo tipo</h2>
    <form method="POST" action="{{ route('caja.categorias.store') }}" class="filtros">
        @csrf
        <div><label>Tipo</label><select name="tipo"><option value="ingreso">Ingreso</option><option value="egreso">Egreso</option></select></div>
        <div style="flex:1"><label>Nombre</label><input type="text" name="nombre" required></div>
        <div><button class="btn">Agregar</button></div>
    </form>
</div>

<div class="grilla g2">
@foreach (['ingreso' => 'Ingresos', 'egreso' => 'Egresos'] as $tipo => $titulo)
    <div class="panel">
        <h2>{{ $titulo }}</h2>
        <table>
            <tbody>
            @foreach ($categorias->where('tipo', $tipo) as $c)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('caja.categorias.update', $c) }}" class="acciones">
                            @csrf @method('PUT')
                            <input type="text" name="nombre" value="{{ $c->nombre }}" style="max-width:220px" @disabled($c->sistema) required>
                            @if ($c->sistema)
                                <span class="cartel azul">automático</span>
                            @else
                                <label class="check"><input type="checkbox" name="activa" value="1" @checked($c->activa)> Activo</label>
                                <button class="btn sec chico">Guardar</button>
                            @endif
                        </form>
                    </td>
                    <td class="num suave">{{ $c->movimientos_count }} mov.</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endforeach
</div>
<p class="ayuda">"Cobro de cuota" lo usa el sistema al registrar cada cobro, por eso no se puede editar.</p>
@endsection
