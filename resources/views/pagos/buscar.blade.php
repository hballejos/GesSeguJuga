@extends('layouts.app')
@section('titulo', 'Cobrar cuota')

@section('contenido')
<div class="encabezado"><h1>Cobrar cuota</h1></div>

<form method="GET" class="panel filtros">
    <div style="flex:1;min-width:240px">
        <label>DNI del jugador (o apellido)</label>
        <input type="search" name="q" value="{{ $q }}" placeholder="Ej.: 45123456" autofocus required style="font-size:18px">
    </div>
    <div><button class="btn">Buscar</button></div>
</form>

@if ($q !== '')
    <div class="panel tabla-env" style="padding:0">
        <table>
            <thead><tr><th>Jugador</th><th>DNI</th><th>Seguro</th><th class="num">Deuda</th><th></th></tr></thead>
            <tbody>
            @forelse ($resultados as $j)
                <tr>
                    <td>{{ $j->nombre_completo }} @if ($j->estado === 'baja')<span class="cartel gris">baja</span>@endif</td>
                    <td>{{ $j->dni }}</td>
                    <td>@include('partials.seguro', ['tiene' => $j->polizas_vigentes > 0])</td>
                    <td class="num">{{ pesos($j->deuda) }}</td>
                    <td class="num"><a class="btn chico" href="{{ route('pagos.create', $j) }}">Cobrar</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="suave">No se encontró ningún jugador.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
