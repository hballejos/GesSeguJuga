{{-- Campos de una póliza. Uso: @include('config._poliza_campos', ['p' => $poliza|null]) (necesita $actividades) --}}
<div class="fila">
    <div class="campo"><label>Nombre *</label><input type="text" name="nombre" value="{{ $p?->nombre }}" required placeholder="Fútbol federado"></div>
    <div class="campo"><label>N° de póliza</label><input type="text" name="numero" value="{{ $p?->numero }}"></div>
    <div class="campo"><label>Vigencia desde</label><input type="date" name="vigencia_desde" value="{{ $p?->vigencia_desde?->format('Y-m-d') }}"></div>
    <div class="campo"><label>Vigencia hasta</label><input type="date" name="vigencia_hasta" value="{{ $p?->vigencia_hasta?->format('Y-m-d') }}">
        <div class="ayuda">Para el aviso de renovación.</div></div>
</div>
<div class="campo"><label>Actividades que cubre</label>
    <div class="checks">
        @forelse ($actividades as $act)
            <label class="check"><input type="checkbox" name="actividades[]" value="{{ $act->id }}" @checked($p && $p->actividades->contains('id', $act->id))> {{ $act->nombre }}</label>
        @empty
            <span class="suave">Primero cargá las actividades.</span>
        @endforelse
    </div>
</div>
<div class="campo"><label>Notas</label><input type="text" name="notas" value="{{ $p?->notas }}" placeholder="Qué cubre, montos, a quién se mandan las altas..."></div>
