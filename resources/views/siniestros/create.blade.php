@extends('layouts.app')
@section('titulo', 'Nuevo siniestro')

@section('contenido')
<div class="encabezado"><h1>Nuevo siniestro deportivo</h1></div>

<form method="POST" action="{{ route('siniestros.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="panel">
        <h2>Jugador</h2>
        @if ($jugador)
            <input type="hidden" name="jugador_id" value="{{ $jugador->id }}">
            <p><b>{{ $jugador->nombre_completo }}</b> – DNI {{ $jugador->dni }}
                @if ($cobertura)
                    <span class="cartel ok">CON SEGURO: {{ $cobertura->nombrePoliza() }}</span>
                @else
                    <span class="cartel mal">SIN SEGURO VIGENTE</span>
                @endif
            </p>
        @else
            <div class="campo">
                <label>Buscar jugador (apellido o DNI) *</label>
                <input type="text" data-buscar-jugador data-url="{{ route('jugadores.buscar') }}" data-destino="jugador_id" autocomplete="off" placeholder="Escribí al menos 2 letras o números">
                <input type="hidden" name="jugador_id" id="jugador_id" value="{{ old('jugador_id') }}">
                <div class="ayuda">O entrá desde la ficha del jugador → "Cargar siniestro", así se completa la aseguradora sola.</div>
            </div>
        @endif
    </div>

    <div class="panel">
        <h2>Datos del siniestro</h2>
        <div class="fila">
            <div class="campo"><label>Fecha del siniestro *</label><input type="date" name="fecha" value="{{ old('fecha', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></div>
            <div class="campo"><label>Hora</label><input type="time" name="hora" value="{{ old('hora') }}"></div>
            <div class="campo"><label>Lugar</label><input type="text" name="lugar" value="{{ old('lugar') }}" placeholder="Ej.: cancha del Club X, partido Sub 14"></div>
            <div class="campo"><label>Fecha de denuncia al seguro</label><input type="date" name="fecha_denuncia" value="{{ old('fecha_denuncia') }}"></div>
            <div class="campo"><label>Aseguradora *</label><select name="aseguradora_id" required>
                <option value="">— elegir —</option>
                @foreach ($aseguradoras as $a)<option value="{{ $a->id }}" @selected(old('aseguradora_id', $cobertura?->poliza?->aseguradora_id ?? $cobertura?->aseguradora_id) == $a->id)>{{ $a->nombre }}</option>@endforeach
            </select></div>
            <div class="campo"><label>N° de siniestro (lo da el seguro)</label><input type="text" name="numero_siniestro" value="{{ old('numero_siniestro') }}"></div>
        </div>
        <div class="campo"><label>Detalle: cómo fue, dónde se lesionó y qué lesión tuvo * <small class="suave">(va como "Descripción del hecho" en la denuncia al seguro)</small></label>
            <textarea name="detalle" style="min-height:200px" required>{{ old('detalle') }}</textarea></div>
        <details>
            <summary>Testigos, acta policial y accidentes anteriores (los pide la denuncia del seguro)</summary>
            @include('siniestros._datos_denuncia', ['s' => null])
        </details>
    </div>

    <div class="panel">
        <h2>Archivos</h2>
        <div class="fila">
            <div class="campo"><label>Tipo</label><select name="tipo_documento">
                @foreach (\App\Models\Adjunto::TIPOS as $t)<option @selected($t === 'Ficha del partido')>{{ $t }}</option>@endforeach
            </select></div>
            <div class="campo" style="grid-column:span 2"><label>Ficha del partido, fotos, denuncia (podés elegir varios)</label>
                <input type="file" name="archivos[]" multiple accept="image/*,.pdf,.doc,.docx"></div>
        </div>
        <p class="ayuda">Después vas a poder seguir agregando atenciones, estudios, recetas y gastos.</p>
    </div>

    <button class="btn">Guardar siniestro</button>
</form>
@endsection
