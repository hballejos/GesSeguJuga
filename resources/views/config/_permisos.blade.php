{{-- Grilla de permisos por módulo. Uso: @include('config._permisos', ['marcados' => [...], 'grupo' => 'p1']) (necesita $modulos) --}}
<div class="grilla g3 permisos">
    @foreach ($modulos as $modulo => $lista)
        <div class="permisos-modulo">
            <label class="check"><input type="checkbox" data-todos="{{ $grupo }}-{{ $loop->index }}"> <b>{{ $modulo }}</b></label>
            @foreach ($lista as $clave => $texto)
                <label class="check"><input type="checkbox" name="permisos[]" value="{{ $clave }}" data-grupo="{{ $grupo }}-{{ $loop->parent->index }}" @checked(in_array($clave, $marcados, true))> {{ $texto }}</label>
            @endforeach
        </div>
    @endforeach
</div>
