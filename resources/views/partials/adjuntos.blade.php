{{-- Uso: @include('partials.adjuntos', ['adjuntos' => $coleccion]) --}}
@if ($adjuntos->count())
    <div class="adjuntos">
        @foreach ($adjuntos as $a)
            <div class="adjunto">
                <a href="{{ route('adjuntos.ver', $a) }}" target="_blank">
                    @if ($a->esImagen())
                        <img src="{{ route('adjuntos.ver', $a) }}" alt="{{ $a->nombre_original }}" loading="lazy">
                    @else
                        <div class="icono">{{ strtoupper(pathinfo($a->nombre_original, PATHINFO_EXTENSION) ?: 'ARCHIVO') }}</div>
                    @endif
                </a>
                @if ($a->tipo_documento)<b>{{ $a->tipo_documento }}</b><br>@endif
                {{ \Illuminate\Support\Str::limit($a->nombre_original, 40) }}<br>
                <small>{{ $a->tamanoTexto() }} ·
                    <a href="{{ route('adjuntos.descargar', $a) }}">Descargar</a></small>
                @if ($a->puedeEliminar(auth()->user()))
                    <form method="POST" action="{{ route('adjuntos.destroy', $a) }}" data-confirmar="¿Eliminar este archivo?" style="margin-top:4px">
                        @csrf @method('DELETE')
                        <button class="btn peligro chico">Eliminar</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@else
    <p class="suave">Sin archivos adjuntos.</p>
@endif
