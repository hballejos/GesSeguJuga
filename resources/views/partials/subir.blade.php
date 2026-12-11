{{-- Formulario para subir archivos. Uso: @include('partials.subir', ['tipo' => 'siniestro', 'id' => 5, 'tipoDefecto' => 'Ficha del partido', 'tipos' => [...] (opcional)]) --}}
<form method="POST" action="{{ route('adjuntos.store', [$tipo, $id]) }}" enctype="multipart/form-data" class="filtros" style="margin-top:8px">
    @csrf
    <div>
        <label>Tipo de documento</label>
        <select name="tipo_documento">
            @foreach ($tipos ?? \App\Models\Adjunto::TIPOS as $t)
                <option @selected($t === ($tipoDefecto ?? null))>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    <div style="flex:1;min-width:220px">
        <label>Archivos (fotos, PDF, escaneos — hasta 20 MB c/u)</label>
        <input type="file" name="archivos[]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt" required>
    </div>
    <div><button class="btn sec">Subir</button></div>
</form>
