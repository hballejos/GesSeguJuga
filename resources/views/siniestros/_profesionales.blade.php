{{-- Selector de profesional agrupado por especialidad. Uso: @include('siniestros._profesionales', ['elegido' => id|null]) --}}
<select name="profesional_id">
    <option value="">—</option>
    @foreach ($profesionales as $especialidad => $lista)
        <optgroup label="{{ $especialidad }}">
            @foreach ($lista as $p)
                <option value="{{ $p->id }}" @selected($elegido == $p->id)>{{ $p->nombre_completo }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
