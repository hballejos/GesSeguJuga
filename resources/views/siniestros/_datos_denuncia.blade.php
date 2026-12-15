{{-- Datos que pide la denuncia de la aseguradora. Uso: @include('siniestros._datos_denuncia', ['s' => $siniestro|null]) --}}
@php
    $testigos = old('testigos', $s?->testigos ?? []);
    $acta = old('acta_policial', $s && $s->acta_policial !== null ? (string) (int) $s->acta_policial : '');
@endphp
<div class="fila">
    <div class="campo"><label>Testigo 1 – apellido y nombre</label><input type="text" name="testigos[0][nombre]" value="{{ $testigos[0]['nombre'] ?? '' }}"></div>
    <div class="campo"><label>Domicilio</label><input type="text" name="testigos[0][domicilio]" value="{{ $testigos[0]['domicilio'] ?? '' }}"></div>
    <div class="campo"><label>Testigo 2 – apellido y nombre</label><input type="text" name="testigos[1][nombre]" value="{{ $testigos[1]['nombre'] ?? '' }}"></div>
    <div class="campo"><label>Domicilio</label><input type="text" name="testigos[1][domicilio]" value="{{ $testigos[1]['domicilio'] ?? '' }}"></div>
</div>
<div class="fila">
    <div class="campo"><label>Testigo 3 – apellido y nombre</label><input type="text" name="testigos[2][nombre]" value="{{ $testigos[2]['nombre'] ?? '' }}"></div>
    <div class="campo"><label>Domicilio</label><input type="text" name="testigos[2][domicilio]" value="{{ $testigos[2]['domicilio'] ?? '' }}"></div>
    <div class="campo"><label>¿Se hizo acta policial?</label><select name="acta_policial">
        <option value="" @selected($acta === '')>—</option>
        <option value="0" @selected($acta === '0')>No</option>
        <option value="1" @selected($acta === '1')>Sí</option>
    </select></div>
    <div class="campo"><label>¿Tuvo antes otros accidentes? ¿Cuáles?</label><input type="text" name="accidentes_previos" value="{{ old('accidentes_previos', $s?->accidentes_previos) }}" maxlength="255"></div>
</div>
