@extends('layouts.app')
@section('titulo', 'Siniestro de '.$s->jugador->nombre_completo)

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Siniestro: {{ $s->jugador->nombre_completo }}</h1>
        <span class="suave">DNI {{ $s->jugador->dni }} · {{ fecha($s->fecha) }} @if ($s->lugar) · {{ $s->lugar }} @endif</span>
        <div style="margin-top:6px">
            <span class="cartel {{ $s->estaAbierto() ? 'aviso' : 'gris' }}">{{ $s->estadoNombre() }}</span>
            @if (! $s->fecha_denuncia) <span class="cartel mal">SIN DENUNCIAR AL SEGURO</span> @endif
        </div>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('siniestros.presentacion', $s) }}">Presentación a la aseguradora</a>
        <a class="btn sec" href="{{ route('siniestros.legajo', $s) }}" target="_blank">Ver legajo (imprimir/PDF)</a>
        <a class="btn sec" href="{{ route('siniestros.zip', $s) }}">Descargar legajo .zip</a>
        <a class="btn sec" href="{{ route('jugadores.show', $s->jugador) }}">Ficha del jugador</a>
    </div>
</div>

<div class="grilla g4" style="margin-bottom:16px">
    <div class="tarjeta"><div class="etiqueta">Atenciones</div><div class="valor">{{ $s->atenciones->count() }}</div></div>
    <div class="tarjeta"><div class="etiqueta">Gastos pagados por el club</div><div class="valor">{{ pesos($totalGastos) }}</div>
        @if ($totalGastos > $totalReintegrable)<div class="suave" style="font-size:12px">{{ pesos($totalGastos - $totalReintegrable) }} no reintegrable · se piden {{ pesos($totalReintegrable) }}</div>@endif</div>
    <div class="tarjeta ok"><div class="etiqueta">Reintegrado por el seguro</div><div class="valor">{{ pesos($s->monto_reintegrado) }}</div></div>
    <div class="tarjeta {{ $totalReintegrable - $s->monto_reintegrado > 0 ? 'mal' : '' }}"><div class="etiqueta">Pendiente de reintegro</div><div class="valor">{{ pesos(max(0, $totalReintegrable - (float) $s->monto_reintegrado)) }}</div></div>
</div>

{{-- ---------- Datos y estado ---------- --}}
<div class="panel">
    <h2>Datos del siniestro</h2>
    <div class="fila">
        <div class="dato"><b>Aseguradora</b>{{ $s->aseguradora?->nombre ?? '—' }}</div>
        <div class="dato"><b>N° de siniestro</b>{{ $s->numero_siniestro ?: '—' }}</div>
        <div class="dato"><b>Fecha de denuncia</b>{{ $s->fecha_denuncia ? fecha($s->fecha_denuncia) : '—' }}</div>
        <div class="dato"><b>Hora</b>{{ $s->horaTexto() ?? '—' }}</div>
        <div class="dato"><b>Acta policial</b>{{ $s->acta_policial === null ? '—' : ($s->acta_policial ? 'Sí' : 'No') }}</div>
    </div>
    @if ($s->listaTestigos())
        <div class="dato"><b>Testigos</b>{{ collect($s->listaTestigos())->map(fn ($t) => $t['nombre'].($t['domicilio'] ? ' ('.$t['domicilio'].')' : ''))->implode(' · ') }}</div>
    @endif
    <div class="dato"><b>Detalle</b><div class="texto-largo">{{ $s->detalle }}</div></div>

    <details>
        <summary>Editar datos / cambiar estado / cargar reintegro</summary>
        <form method="POST" action="{{ route('siniestros.update', $s) }}">
            @csrf @method('PUT')
            <div class="fila">
                <div class="campo"><label>Estado</label><select name="estado">
                    @foreach (\App\Models\Siniestro::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($s->estado === $k)>{{ $v }}</option>@endforeach
                </select></div>
                <div class="campo"><label>Fecha del siniestro</label><input type="date" name="fecha" value="{{ $s->fecha->format('Y-m-d') }}" required></div>
                <div class="campo"><label>Hora</label><input type="time" name="hora" value="{{ $s->horaTexto() }}"></div>
                <div class="campo"><label>Lugar</label><input type="text" name="lugar" value="{{ $s->lugar }}"></div>
                <div class="campo"><label>Fecha de denuncia</label><input type="date" name="fecha_denuncia" value="{{ $s->fecha_denuncia?->format('Y-m-d') }}"></div>
                <div class="campo"><label>Aseguradora *</label><select name="aseguradora_id" required>
                    <option value="">— elegir —</option>
                    @foreach ($aseguradoras as $a)<option value="{{ $a->id }}" @selected($s->aseguradora_id === $a->id)>{{ $a->nombre }}</option>@endforeach
                </select></div>
                <div class="campo"><label>N° de siniestro</label><input type="text" name="numero_siniestro" value="{{ $s->numero_siniestro }}"></div>
                <div class="campo"><label>Monto reintegrado ($)</label><input type="number" step="0.01" min="0" name="monto_reintegrado" value="{{ $s->monto_reintegrado }}"></div>
            </div>
            <div class="campo"><label>Detalle (va como "Descripción del hecho" en la denuncia)</label><textarea name="detalle" style="min-height:180px" required>{{ $s->detalle }}</textarea></div>
            @include('siniestros._datos_denuncia', ['s' => $s])
            <button class="btn">Guardar</button>
        </form>
        @can('siniestros.eliminar')
            <form method="POST" action="{{ route('siniestros.destroy', $s) }}" data-confirmar="¿Eliminar el siniestro con TODAS sus atenciones, gastos y archivos? No se puede deshacer." style="margin-top:8px">
                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar siniestro</button>
            </form>
        @endcan
    </details>

    <h3 style="margin-top:14px">Archivos del siniestro (ficha del partido, denuncia, fotos)</h3>
    @include('partials.adjuntos', ['adjuntos' => $s->adjuntos])
    @include('partials.subir', ['tipo' => 'siniestro', 'id' => $s->id, 'tipoDefecto' => 'Ficha del partido'])
</div>

{{-- ---------- Historial de atenciones ---------- --}}
<div class="panel">
    <h2>Historial de atenciones</h2>
    @forelse ($s->atenciones as $n => $at)
        <div style="border:1px solid var(--borde);border-radius:8px;padding:12px;margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
                <div><b>{{ $n + 1 }}. {{ fecha($at->fecha) }} {{ $at->horaTexto() }} – {{ $at->tipo }}</b>
                    @if ($at->atendidoPor()) <div>Atendió: {{ $at->atendidoPor() }}
                        @if ($at->profesional?->telefono) · <a href="tel:{{ preg_replace('/[^\d+]/', '', $at->profesional->telefono) }}">{{ $at->profesional->telefono }}</a>@endif
                    </div> @endif
                </div>
                @if ($at->gastos->count())<span class="cartel azul">gastos {{ pesos($at->gastos->sum('monto')) }}</span>@endif
            </div>
            @if ($at->detalle)<div class="texto-largo" style="margin-top:6px">{{ $at->detalle }}</div>@endif
            @include('partials.adjuntos', ['adjuntos' => $at->adjuntos])
            <details>
                <summary>Adjuntar receta / estudio / historia clínica</summary>
                @include('partials.subir', ['tipo' => 'atencion', 'id' => $at->id, 'tipoDefecto' => 'Receta'])
            </details>
            <details>
                <summary>Editar atención</summary>
                <form method="POST" action="{{ route('atenciones.update', $at) }}">
                    @csrf @method('PUT')
                    <div class="fila">
                        <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ $at->fecha->format('Y-m-d') }}" required></div>
                        <div class="campo"><label>Hora</label><input type="time" name="hora" value="{{ $at->hora ? substr($at->hora, 0, 5) : '' }}"></div>
                        <div class="campo"><label>Tipo</label><input type="text" name="tipo" value="{{ $at->tipo }}" list="tipos-atencion" required></div>
                        <div class="campo"><label>Profesional</label>@include('siniestros._profesionales', ['elegido' => $at->profesional_id])</div>
                        <div class="campo"><label>Otro / lugar</label><input type="text" name="prestador" value="{{ $at->prestador }}"></div>
                    </div>
                    <div class="campo"><label>Detalle</label><textarea name="detalle">{{ $at->detalle }}</textarea></div>
                    <button class="btn chico">Guardar</button>
                </form>
                @can('siniestros.eliminar')
                    <form method="POST" action="{{ route('atenciones.destroy', $at) }}" data-confirmar="¿Eliminar esta atención y sus archivos?" style="margin-top:6px">
                        @csrf @method('DELETE') <button class="btn peligro chico">Eliminar atención</button>
                    </form>
                @endcan
            </details>
        </div>
    @empty
        <p class="suave">Todavía no hay atenciones cargadas.</p>
    @endforelse

    <details @if ($s->atenciones->isEmpty()) open @endif>
        <summary>+ Nueva atención</summary>
        <form method="POST" action="{{ route('siniestros.atenciones.store', $s) }}" enctype="multipart/form-data">
            @csrf
            <div class="fila">
                <div class="campo"><label>Fecha *</label><input type="date" name="fecha" value="{{ now()->format('Y-m-d') }}" required></div>
                <div class="campo"><label>Hora</label><input type="time" name="hora"></div>
                <div class="campo"><label>Tipo *</label><input type="text" name="tipo" list="tipos-atencion" placeholder="Consulta, Kinesiología..." required></div>
                <div class="campo"><label>Profesional que lo atendió</label>@include('siniestros._profesionales', ['elegido' => null])
                    <div class="ayuda">¿No está? Cargalo en <a href="{{ route('profesionales.index') }}" target="_blank">Profesionales</a>.</div></div>
                <div class="campo"><label>Otro / lugar (guardia, clínica)</label><input type="text" name="prestador"></div>
            </div>
            <div class="campo"><label>Detalle (diagnóstico, indicaciones, próximos pasos)</label><textarea name="detalle"></textarea></div>
            <div class="fila">
                <div class="campo"><label>Tipo de archivo</label><select name="tipo_documento">
                    @foreach (\App\Models\Adjunto::TIPOS as $t)<option @selected($t === 'Receta')>{{ $t }}</option>@endforeach
                </select></div>
                <div class="campo" style="grid-column:span 2"><label>Archivos (recetas, resonancias, radiografías…)</label><input type="file" name="archivos[]" multiple accept="image/*,.pdf,.doc,.docx"></div>
            </div>
            <button class="btn">Agregar atención</button>
        </form>
    </details>
    <datalist id="tipos-atencion">@foreach (\App\Models\Atencion::TIPOS as $t)<option value="{{ $t }}">@endforeach</datalist>
</div>

{{-- ---------- Gastos ---------- --}}
<div class="panel">
    <h2>Gastos (pagados por el club contra factura)</h2>
    <p class="ayuda" style="margin-top:-6px">Estos gastos arman el legajo para pedir el reintegro. <b>No se cuentan en Caja.</b></p>
    <div class="tabla-env"><table>
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Concepto</th><th>Proveedor</th><th>Comprobante</th><th>Atención</th><th class="num">Monto</th><th>Archivo</th>@can('siniestros.eliminar')<th></th>@endcan</tr></thead>
        <tbody>
        @forelse ($s->gastos as $g)
            <tr>
                <td>{{ fecha($g->fecha) }}</td>
                <td>{{ $g->tipo ?? '—' }}</td>
                <td>{{ $g->concepto }}
                    @if (! $g->reintegrable)<span class="cartel gris" title="La aseguradora no reintegra este gasto">no reintegrable</span>@endif
                    @can('siniestros.editar')
                        <form method="POST" action="{{ route('gastos.reintegrable', $g) }}" class="inline">@csrf
                            <button class="btn sec chico" style="padding:1px 6px;font-size:11px" title="Cambiar">{{ $g->reintegrable ? 'marcar no reintegrable' : 'marcar reintegrable' }}</button></form>
                    @endcan
                </td>
                <td>{{ $g->proveedor }}</td>
                <td>{{ $g->comprobante_numero }}</td>
                <td>{{ $g->atencion ? fecha($g->atencion->fecha).' '.$g->atencion->tipo : '' }}</td>
                <td class="num">{{ pesos($g->monto) }}</td>
                <td>
                    @foreach ($g->adjuntos as $a)
                        <a href="{{ route('adjuntos.ver', $a) }}" target="_blank">ver</a>@if (! $loop->last), @endif
                    @endforeach
                    <details style="margin:2px 0">
                        <summary style="padding:2px 0;font-weight:400">adjuntar</summary>
                        <form method="POST" action="{{ route('adjuntos.store', ['gasto', $g->id]) }}" enctype="multipart/form-data">
                            @csrf <input type="hidden" name="tipo_documento" value="Factura / comprobante">
                            <input type="file" name="archivos[]" multiple required accept="image/*,.pdf">
                            <button class="btn sec chico" style="margin-top:4px">Subir</button>
                        </form>
                    </details>
                </td>
                @can('siniestros.eliminar')
                    <td><form method="POST" action="{{ route('gastos.destroy', $g) }}" data-confirmar="¿Eliminar este gasto y su comprobante?">@csrf @method('DELETE')<button class="btn peligro chico">×</button></form></td>
                @endcan
            </tr>
        @empty
            <tr><td colspan="9" class="suave">Sin gastos cargados.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr><td colspan="6">Total gastos</td><td class="num">{{ pesos($totalGastos) }}</td><td colspan="2"></td></tr>
            @if ($s->gastos->where('reintegrable', false)->isNotEmpty())
                <tr><td colspan="6">No reintegrables (traslados, etc.)</td><td class="num">{{ pesos($s->gastos->where('reintegrable', false)->sum('monto')) }}</td><td colspan="2"></td></tr>
                <tr><td colspan="6"><b>A pedir a la aseguradora</b></td><td class="num"><b>{{ pesos($s->gastos->where('reintegrable', true)->sum('monto')) }}</b></td><td colspan="2"></td></tr>
            @endif
        </tfoot>
    </table></div>

    <details>
        <summary>+ Nuevo gasto</summary>
        <form method="POST" action="{{ route('siniestros.gastos.store', $s) }}" enctype="multipart/form-data">
            @csrf
            <div class="fila">
                <div class="campo"><label>Fecha *</label><input type="date" name="fecha" value="{{ now()->format('Y-m-d') }}" required></div>
                <div class="campo"><label>Tipo</label><select name="tipo">
                    <option value="">—</option>
                    @foreach (\App\Models\GastoSiniestro::TIPOS as $t)<option value="{{ $t }}">{{ $t }}@if ($s->aseguradora && ! $s->aseguradora->reintegra($t)) (no reintegrable)@endif</option>@endforeach
                </select></div>
                <div class="campo"><label>Concepto *</label><input type="text" name="concepto" placeholder="Resonancia de rodilla" required></div>
                <div class="campo"><label>Proveedor</label><input type="text" name="proveedor"></div>
                <div class="campo"><label>N° factura / comprobante</label><input type="text" name="comprobante_numero"></div>
                <div class="campo"><label>Monto *</label><input type="number" step="0.01" min="0.01" name="monto" required></div>
                <div class="campo"><label>Atención relacionada</label><select name="atencion_id">
                    <option value="">—</option>
                    @foreach ($s->atenciones as $at)<option value="{{ $at->id }}">{{ fecha($at->fecha) }} – {{ $at->tipo }}{{ $at->profesional ? ' – '.$at->profesional->nombre_completo : '' }}</option>@endforeach
                </select></div>
            </div>
            <div class="campo"><label>Comprobante escaneado / foto</label><input type="file" name="archivos[]" multiple accept="image/*,.pdf"></div>
            <button class="btn">Agregar gasto</button>
        </form>
    </details>
</div>
@endsection
