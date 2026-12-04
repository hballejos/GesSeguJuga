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
    <h2>1. Prepará el archivo</h2>
    <p>Descargá la plantilla, abrila con Excel y completá una fila por jugador. Después usá <b>Archivo → Guardar como → CSV (delimitado por comas)</b>.</p>
    <a class="btn sec" href="{{ route('importar.plantilla') }}">Descargar plantilla CSV</a>
    <p class="ayuda" style="margin-top:10px">
        Columnas: <code>{{ implode(', ', $columnas) }}</code>.<br>
        Fechas en formato dd/mm/aaaa. Las actividades tienen que existir (se crean en "Actividades y categorías");
        las categorías y aseguradoras que no existan se crean solas. Si el DNI ya está cargado, se actualizan sus datos (no se duplica).
    </p>
</div>

<div class="panel">
    <h2>2. Subilo</h2>
    <form method="POST" action="{{ route('importar.store') }}" enctype="multipart/form-data" class="filtros">
        @csrf
        <div style="flex:1"><label>Archivo CSV</label><input type="file" name="archivo" accept=".csv,.txt" required></div>
        <div><button class="btn">Importar</button></div>
    </form>
</div>
@endsection
