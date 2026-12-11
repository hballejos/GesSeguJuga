{{-- Grupo plegable del menú.
     items: [texto, ruta, activo, permiso]
       activo: lista de rutas, o un prefijo terminado en "." (null = la misma ruta)
       permiso: el que hace falta para ver la opción ("a|b" = cualquiera) --}}
@php
    $ruta = request()->route()?->getName() ?? '';
    $usuario = auth()->user();
    $visibles = collect($items)->filter(fn ($item) => empty($item[3]) || $usuario->puedeAlguno(explode('|', $item[3])));
    $esActivo = function ($item) use ($ruta) {
        $a = $item[2] ?? [$item[1]];
        return is_array($a) ? in_array($ruta, $a, true) : str_starts_with($ruta, $a);
    };
    $abierto = $visibles->contains($esActivo);
@endphp
@if ($visibles->isNotEmpty())
    <details class="grupo" data-menu="{{ $id }}" @if ($abierto) open data-activo @endif>
        <summary class="titulo">{{ $titulo }}</summary>
        @foreach ($visibles as $item)
            <a href="{{ route($item[1]) }}" class="{{ $esActivo($item) ? 'activo' : '' }}">{{ $item[0] }}</a>
        @endforeach
    </details>
@endif
