@extends('layouts.hoja', ['apaisada' => true])
@section('titulo', $titulo)
@section('encabezado', $titulo)
@section('botones')
    <a class="btn sec" href="{{ request()->fullUrlWithQuery(['formato' => 'excel']) }}">Descargar Excel</a>
    <a class="btn sec" href="{{ route('seguros.index', ['ver' => request()->filled('envio') ? 'envios' : ($tipo === 'baja' ? 'bajas' : 'altas')] + array_filter(request()->only('poliza', 'actividad', 'categoria'))) }}">Volver</a>
@endsection

@section('contenido')
    @foreach ($polizas as $p)
        <p style="margin:0 0 4px"><b>{{ $p->aseguradora?->nombre }}</b> · Póliza {{ $p->nombre }} @if ($p->numero) N° {{ $p->numero }} @endif</p>
    @endforeach
    <p>Solicitamos {{ $tipo === 'baja' ? 'la BAJA' : 'el ALTA' }} de las siguientes personas ({{ $filas->count() }}):</p>
    <table>
        <thead><tr>
            <th class="num">N°</th><th>Apellido y nombre</th><th>DNI</th><th>Fecha de nac.</th><th>Sexo</th><th>Actividad / Categoría</th>
            @if ($polizas->count() !== 1)<th>Póliza</th>@endif
            <th>{{ $tipo === 'baja' ? 'Fecha de baja' : 'Fecha de alta' }}</th>
        </tr></thead>
        <tbody>
        @forelse ($filas as $i => $f)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $f->jugador->apellido }}, {{ $f->jugador->nombre }}</td>
                <td>{{ $f->jugador->dni }}</td>
                <td>{{ fecha($f->jugador->fecha_nacimiento) }}</td>
                <td>{{ $f->jugador->sexo }}</td>
                <td>{{ $f->jugador->inscripciones->where('activa', true)->map(fn ($x) => $x->descripcion())->implode(' / ') }}</td>
                @if ($polizas->count() !== 1)<td>{{ $f->poliza?->titulo() }}</td>@endif
                <td>{{ $f->fecha ? fecha($f->fecha) : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="suave">No hay personas en este listado.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="firmas" style="grid-template-columns:1fr 1fr">
        <div>Firma y aclaración – {{ \App\Support\Marca::nombreClub() }}</div>
        <div>Recibido – Aseguradora</div>
    </div>
@endsection
