@extends('layouts.app')
@section('titulo', 'Importar padrón')

@section('contenido')
<div class="encabezado"><h1>Importar padrón de jugadores</h1></div>

@if (session('errores_importacion'))
    <div class="alerta aviso">
        Filas con observaciones ({{ count(session('errores_importacion')) }}):
        <ul>@foreach (session('errores_importacion') as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="panel">
    <h2>1. Descargá la plantilla</h2>
    <p>Es un Excel con una fila por jugador. La <b>actividad y categoría</b> se eligen de una lista desplegable
        que sale de lo cargado en <a href="{{ route('actividades.index') }}">Actividades y categorías</a>
        (solapa "Listas"), así no se cargan datos inválidos. También trae listas para sexo y relación del tutor.</p>
    <a class="btn" href="{{ route('importar.plantilla') }}">Descargar plantilla Excel</a>
    <p class="ayuda" style="margin-top:10px">
        Si agregás actividades o categorías nuevas, bajá la plantilla de nuevo para que aparezcan en la lista.<br>
        Nombres y apellidos se guardan siempre con el mismo criterio: "PÉREZ DE LA FUENTE" queda "Pérez de la Fuente".
    </p>
</div>

<div class="panel">
    <h2>2. Completala y subila</h2>
    <form method="POST" action="{{ route('importar.store') }}" enctype="multipart/form-data" class="filtros">
        @csrf
        <div style="flex:1"><label>Archivo Excel (.xlsx) o CSV</label><input type="file" name="archivo" accept=".xlsx,.csv,.txt" required></div>
        <div><button class="btn">Importar</button></div>
    </form>
    <p class="ayuda">
        Si el DNI ya está cargado, se actualizan sus datos (no se duplica). Las actividades y categorías tienen que existir.
        Si completás "Asegurado desde", queda asegurado en las pólizas de su actividad; si no, aparece en
        <a href="{{ route('seguros.index') }}">Seguros → Altas pendientes</a>.<br>
        Columnas: {{ implode(' · ', array_map(fn ($t) => rtrim($t, ' *'), $columnas)) }}.
    </p>
</div>
@endsection
