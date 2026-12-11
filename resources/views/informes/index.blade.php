@extends('layouts.app')
@section('titulo', 'Informes')

@section('contenido')
<div class="encabezado">
    <div><h1>Informes</h1><span class="suave">Todos se pueden imprimir (o guardar en PDF) y bajar en Excel.</span></div>
</div>

<div class="grilla g3">
    @foreach ($informes as $clave => [$titulo, $descripcion])
        <a class="tarjeta informe" href="{{ route('informes.ver', $clave) }}">
            <div class="etiqueta">{{ $titulo }}</div>
            <div class="suave">{{ $descripcion }}</div>
        </a>
    @endforeach
</div>

<div class="panel" style="margin-top:16px">
    <h2>Formularios y listados</h2>
    <div class="grilla g3">
        <a class="tarjeta informe" href="{{ route('jugadores.ficha-alta') }}" target="_blank">
            <div class="etiqueta">Ficha de alta (en blanco)</div>
            <div class="suave">Para que completen los padres o tutores. Trae las actividades y categorías del club.</div>
        </a>
        @can('seguros.ver')
        <a class="tarjeta informe" href="{{ route('seguros.index', ['ver' => 'envios']) }}">
            <div class="etiqueta">Altas y bajas enviadas al seguro</div>
            <div class="suave">Cada listado mandado a la aseguradora, para volver a imprimirlo.</div>
        </a>
        @endcan
        @can('seguros.ver')
        <a class="tarjeta informe" href="{{ route('seguros.index') }}">
            <div class="etiqueta">Altas y bajas pendientes del seguro</div>
            <div class="suave">Lo que falta mandar a la aseguradora.</div>
        </a>
        @endcan
        @can('jugadores.exportar')
        <a class="tarjeta informe" href="{{ route('jugadores.exportar', ['estado' => 'activo']) }}">
            <div class="etiqueta">Padrón completo (Excel)</div>
            <div class="suave">Jugadores activos con actividad, seguro y tutor. Con filtros desde el listado de Jugadores.</div>
        </a>
        @endcan
        @can('cuotas.ver')
        <a class="tarjeta informe" href="{{ route('cuotas.deudores') }}">
            <div class="etiqueta">Deudores</div>
            <div class="suave">Quién debe y cuánto, con aviso por WhatsApp.</div>
        </a>
        @endcan
        @can('caja.ver')
        <a class="tarjeta informe" href="{{ route('caja.cierres') }}">
            <div class="etiqueta">Cierres de caja</div>
            <div class="suave">Efectivo y transferencias por cierre.</div>
        </a>
        @endcan
    </div>
</div>
@endsection
