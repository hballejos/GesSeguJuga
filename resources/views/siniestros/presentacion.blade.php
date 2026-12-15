@extends('layouts.app')
@section('titulo', 'Presentación a la aseguradora')

@section('contenido')
@php($faltan = collect($controles)->where('nivel', 'falta')->count())
@php($avisos = collect($controles)->where('nivel', 'aviso')->count())
<div class="encabezado">
    <div>
        <h1>Presentación a la aseguradora</h1>
        <span class="suave">{{ $s->jugador->nombre_completo }} · siniestro del {{ fecha($s->fecha) }}
            @if ($s->numero_siniestro) · N° {{ $s->numero_siniestro }} @endif · {{ $aseguradora?->nombre ?? 'sin aseguradora' }}</span>
    </div>
    <div class="acciones"><a class="btn sec" href="{{ route('siniestros.show', $s) }}">Volver al siniestro</a></div>
</div>

@if (! $aseguradora)
    <div class="alerta mal">
        <b>Este siniestro no está vinculado a una aseguradora.</b> Es un requisito previo para armar la denuncia, la solicitud de pago y la carpeta.
        @can('siniestros.editar')
            <div style="margin-top:8px"><a class="btn chico" href="{{ route('siniestros.show', $s) }}">Ir al siniestro → Editar datos → Aseguradora</a></div>
        @endcan
    </div>
@else
<div class="grilla g2">
    {{-- ---------- Controles ---------- --}}
    <div class="panel">
        <h2>Antes de mandar
            @if ($faltan)<span class="cartel mal">faltan {{ $faltan }}</span>@elseif ($avisos)<span class="cartel aviso">revisar {{ $avisos }}</span>@else<span class="cartel ok">todo listo</span>@endif
        </h2>
        <ul class="controles">
            @foreach ($controles as $c)
                <li class="{{ $c['nivel'] }}"><span class="icono">{{ ['ok' => '✔', 'aviso' => '!', 'falta' => '✖'][$c['nivel']] }}</span> {{ $c['texto'] }}</li>
            @endforeach
        </ul>
        <p class="ayuda">Se puede descargar igual aunque falte algo: lo que no esté cargado queda en blanco para completar a mano.</p>
    </div>

    {{-- ---------- Montos ---------- --}}
    <div class="panel">
        <h2>Montos</h2>
        <div class="tarjetas" style="grid-template-columns:1fr 1fr">
            <div class="tarjeta ok"><div class="etiqueta">Se solicita (reintegrable)</div><div class="valor">{{ pesos($datos['reintegrable']) }}</div></div>
            <div class="tarjeta"><div class="etiqueta">No reintegrable (no se pide)</div><div class="valor">{{ pesos($datos['no_reintegrable']) }}</div></div>
        </div>
        <p class="suave" style="margin-top:8px">En letras: pesos {{ numero_a_letras($datos['reintegrable']) }}.</p>
        @if ($datos['no_reintegrable'] > 0)
            <p class="ayuda">Los gastos no reintegrables (por ejemplo traslados) figuran aparte en la liquidación y sus comprobantes no van en la carpeta.
                Para cambiar alguno: en el siniestro, botón "marcar reintegrable".</p>
        @endif
        @if ($datos['menor'])
            <p class="ayuda">Es menor de edad: la solicitud de pago la firma {{ $datos['tutor'] ?: 'el padre, la madre o el tutor' }}.</p>
        @endif
    </div>
</div>

{{-- ---------- Documentos ---------- --}}
<div class="panel">
    <h2>Documentos</h2>
    <div class="grilla g3">
        @if ($formato === 'sancor')
            <div class="tarjeta informe">
                <div class="etiqueta">1. Denuncia de siniestro</div>
                <div class="suave">Formulario oficial de SANCOR completado. Firman el accidentado (o su padre/madre) y el médico (página 2).</div>
                <a class="btn chico" style="margin-top:8px" href="{{ route('siniestros.presentacion.descargar', [$s, 'denuncia']) }}">Descargar PDF</a>
            </div>
            <div class="tarjeta informe">
                <div class="etiqueta">2. Solicitud de pago</div>
                <div class="suave">Nota de reintegro a terceros con el monto en letras y el CBU del club.</div>
                <span class="acciones" style="margin-top:8px">
                    <a class="btn chico" href="{{ route('siniestros.presentacion.descargar', [$s, 'nota-pdf']) }}">PDF</a>
                    <a class="btn sec chico" href="{{ route('siniestros.presentacion.descargar', [$s, 'nota-word']) }}">Word (para editar)</a>
                </span>
            </div>
        @endif
        <div class="tarjeta informe">
            <div class="etiqueta">{{ $formato === 'sancor' ? '3.' : '1.' }} Liquidación de gastos</div>
            <div class="suave">Detalle de los gastos que se piden y, aparte, los no reintegrables.</div>
            <a class="btn chico" style="margin-top:8px" href="{{ route('siniestros.presentacion.descargar', [$s, 'liquidacion']) }}">Descargar PDF</a>
        </div>
    </div>
    @if ($aseguradora && ! $formato)
        <p class="ayuda" style="margin-top:12px"><b>{{ $aseguradora->nombre }}</b> no tiene formularios propios asignados: solo se arma la liquidación y la carpeta.
            Se asignan en Configuración → Aseguradoras → Datos de la aseguradora → "Formularios para presentar siniestros".</p>
    @endif

    <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--borde)">
        <a class="btn" href="{{ route('siniestros.presentacion.descargar', [$s, 'zip']) }}">Descargar todo junto (.zip)</a>
        <span class="ayuda" style="margin-left:8px">Formularios + liquidación + DNI + comprobante de CBU + comprobantes de los gastos reintegrables + estudios y recetas.</span>
    </div>
</div>

@can('siniestros.editar')
    <div class="panel">
        <h2>Después de mandarlo</h2>
        <form method="POST" action="{{ route('siniestros.presentado', $s) }}" class="filtros">
            @csrf
            <div><label>Marcar el siniestro como</label><select name="estado">
                <option value="denunciado" @selected($s->estado === 'abierto')>Denunciado al seguro</option>
                <option value="reintegro_solicitado" @selected($s->estado !== 'abierto')>Reintegro solicitado</option>
            </select></div>
            <div><button class="btn sec">Guardar</button></div>
        </form>
        <p class="ayuda">Si no tenía fecha de denuncia, se pone la de hoy. Cuando la aseguradora pague, cargá el monto en "Editar datos" del siniestro.</p>
    </div>
@endcan
@endif
@endsection
