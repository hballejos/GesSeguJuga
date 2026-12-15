@extends('layouts.app')
@section('titulo', 'Aseguradoras y pólizas')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Aseguradoras y pólizas</h1>
        <span class="suave">Cada aseguradora puede tener varias pólizas. En cada póliza se marcan las actividades que cubre:
            así el sistema sabe en qué póliza hay que dar de alta a cada jugador.</span>
    </div>
    <div class="acciones"><a class="btn sec" href="{{ route('seguros.index') }}">Ir a altas y bajas</a></div>
</div>

@foreach ($aseguradoras as $a)
    <div class="panel">
        <h2>
            <span>{{ $a->nombre }} @unless ($a->activa) <span class="cartel gris">inactiva</span> @endunless</span>
            <span class="suave" style="font-weight:400;font-size:13px">{{ collect([$a->contacto, $a->telefono, $a->email])->filter()->implode(' · ') }}</span>
        </h2>
        @if ($a->notas)<p class="suave" style="margin-top:0">{{ $a->notas }}</p>@endif

        @forelse ($a->polizas as $p)
            <div class="poliza-caja {{ $p->activa ? '' : 'inactiva' }}">
                <div class="poliza-cab">
                    <div>
                        <b>{{ $p->nombre }}</b> @if ($p->numero) <span class="suave">· N° {{ $p->numero }}</span> @endif
                        @unless ($p->activa) <span class="cartel gris">inactiva</span> @endunless
                        @if ($p->vigencia_hasta)
                            <span class="cartel {{ $p->vigencia_hasta->isPast() ? 'mal' : ($p->vigencia_hasta->lte(now()->addDays((int) cfg('dias_aviso_poliza', '30'))) ? 'aviso' : 'gris') }}">
                                vigencia {{ $p->vigencia_desde ? fecha($p->vigencia_desde).' al ' : 'hasta ' }}{{ fecha($p->vigencia_hasta) }}</span>
                        @endif
                        <div class="suave">
                            Cubre: {{ $p->actividades->pluck('nombre')->implode(', ') ?: '— ninguna actividad marcada —' }}
                            · <a href="{{ route('jugadores.index', ['seguro' => 'con']) }}">{{ $p->asegurados_count }} asegurados</a>
                        </div>
                        @if ($p->actividades->isEmpty())
                            <div class="cartel aviso" style="margin-top:4px">Marcá qué actividades cubre para que aparezcan las altas pendientes</div>
                        @endif
                    </div>
                </div>
                @include('partials.adjuntos', ['adjuntos' => $p->adjuntos])
                <details>
                    <summary>Editar póliza / subir PDF</summary>
                    <form method="POST" action="{{ route('polizas.update', $p) }}">
                        @csrf @method('PUT')
                        @include('config._poliza_campos', ['p' => $p])
                        <label class="check"><input type="checkbox" name="activa" value="1" @checked($p->activa)> Activa (se usa para nuevas altas)</label>
                        <div class="acciones" style="margin-top:8px"><button class="btn chico">Guardar</button></div>
                    </form>
                    @include('partials.subir', ['tipo' => 'poliza', 'id' => $p->id, 'tipoDefecto' => 'Póliza'])
                    @can('config.aseguradoras')
                        <form method="POST" action="{{ route('polizas.destroy', $p) }}" data-confirmar="¿Eliminar la póliza {{ $p->nombre }}?" style="margin-top:6px">
                            @csrf @method('DELETE') <button class="btn peligro chico">Eliminar póliza</button>
                        </form>
                    @endcan
                </details>
            </div>
        @empty
            <p class="suave">Todavía no tiene pólizas cargadas.</p>
        @endforelse

        <details style="margin-top:10px" @if ($a->polizas->isEmpty()) open @endif>
            <summary>+ Agregar póliza a {{ $a->nombre }}</summary>
            <form method="POST" action="{{ route('polizas.store', $a) }}" enctype="multipart/form-data">
                @csrf
                @include('config._poliza_campos', ['p' => null])
                <div class="campo"><label>PDF de la póliza (opcional, se pueden subir varios)</label>
                    <input type="file" name="archivos[]" multiple accept=".pdf,image/*"></div>
                <button class="btn chico">Agregar póliza</button>
            </form>
        </details>

        <details style="margin-top:6px">
            <summary>Datos de la aseguradora</summary>
            <form method="POST" action="{{ route('aseguradoras.update', $a) }}">
                @csrf @method('PUT')
                <div class="fila">
                    <div class="campo"><label>Nombre</label><input type="text" name="nombre" value="{{ $a->nombre }}" required></div>
                    <div class="campo"><label>Teléfono</label><input type="text" name="telefono" value="{{ $a->telefono }}"></div>
                    <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $a->email }}"></div>
                    <div class="campo"><label>Contacto / productor</label><input type="text" name="contacto" value="{{ $a->contacto }}"></div>
                </div>
                <div class="campo"><label>Notas</label><textarea name="notas">{{ $a->notas }}</textarea></div>
                <div class="campo"><label>Formularios para presentar siniestros</label><select name="formato">
                    <option value="">Ninguno (se arma solo el legajo)</option>
                    @foreach (\App\Models\Aseguradora::FORMATOS as $k => $v)<option value="{{ $k }}" @selected($a->formato === $k)>{{ $v }}</option>@endforeach
                </select></div>
                <div class="campo"><label>Gastos que NO reintegra</label>
                    <div class="checks">
                        @foreach (\App\Models\GastoSiniestro::TIPOS as $t)
                            <label class="check"><input type="checkbox" name="no_reintegrables[]" value="{{ $t }}" @checked(in_array($t, (array) $a->no_reintegrables, true))> {{ $t }}</label>
                        @endforeach
                    </div>
                    <div class="ayuda">Al cargar un gasto de ese tipo en un siniestro, queda marcado como no reintegrable (se puede cambiar).</div>
                </div>
                <label class="check"><input type="checkbox" name="activa" value="1" @checked($a->activa)> Activa</label>
                <div class="acciones" style="margin-top:6px"><button class="btn chico">Guardar</button></div>
            </form>
            <form method="POST" action="{{ route('aseguradoras.destroy', $a) }}" data-confirmar="¿Eliminar {{ $a->nombre }}?" style="margin-top:6px">
                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar aseguradora</button>
            </form>
        </details>
    </div>
@endforeach

<div class="panel">
    <h2>Nueva aseguradora</h2>
    <form method="POST" action="{{ route('aseguradoras.store') }}">
        @csrf
        <div class="fila">
            <div class="campo"><label>Nombre *</label><input type="text" name="nombre" required></div>
            <div class="campo"><label>Teléfono</label><input type="text" name="telefono"></div>
            <div class="campo"><label>Email</label><input type="email" name="email"></div>
            <div class="campo"><label>Contacto / productor</label><input type="text" name="contacto"></div>
        </div>
        <div class="campo"><label>Notas</label><input type="text" name="notas" placeholder="Plazo de denuncia, documentación que piden, etc."></div>
        <button class="btn">Agregar</button>
    </form>
</div>
@endsection
