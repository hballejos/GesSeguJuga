{{-- Campos para dar de alta en el período (uno o varios jugadores). $sufijo distingue los selects si hay más de un formulario. --}}
<div class="fila" style="align-items:end">
    <div class="campo"><label>Actividad</label>
        <label class="check"><input type="radio" name="modo" value="anterior" @checked(old('modo', 'anterior') === 'anterior')> La misma que hacía la última vez</label>
        <label class="check"><input type="radio" name="modo" value="elegida" @checked(old('modo') === 'elegida')> Esta:</label>
    </div>
    <div class="campo"><label>Actividad elegida</label>
        <select name="actividad_id" data-actividad="{{ $sufijo }}">
            <option value="">—</option>
            @foreach ($actividades->where('activa', true) as $a)
                <option value="{{ $a->id }}" @selected(old('actividad_id') == $a->id)>{{ $a->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="campo"><label>Categoría</label>
        <select name="categoria_id" data-categorias="{{ $sufijo }}">
            <option value="">—</option>
            @foreach ($actividades->where('activa', true) as $a)
                @foreach ($a->categorias as $c)
                    <option value="{{ $c->id }}" data-act="{{ $a->id }}" @selected(old('categoria_id') == $c->id)>{{ $c->nombre }}</option>
                @endforeach
            @endforeach
        </select>
    </div>
    <div class="campo"><label>Alta desde</label><input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required></div>
</div>
<p class="ayuda" style="margin-top:0">Si elegís una actividad, la categoría que pongas se aplica a todos los tildados (revisala: con la edad puede cambiar).
    Quedan en <b>Seguros → Altas pendientes</b> de las pólizas de su actividad, para mandarlos a la aseguradora.</p>
