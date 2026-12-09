@extends('layouts.app')
@section('titulo', $jugador->nombre_completo)

@section('contenido')
<div class="encabezado">
    <div class="jugador-cabecera">
        <div class="foto-jugador" id="foto-jugador">
            @if ($jugador->fotoUrl())
                <img src="{{ $jugador->fotoUrl() }}" alt="Foto de {{ $jugador->nombre_completo }}">
            @else
                <span>{{ mb_substr($jugador->nombre, 0, 1) }}{{ mb_substr($jugador->apellido, 0, 1) }}</span>
            @endif
        </div>
        <div>
        <h1>{{ $jugador->apellido }}, {{ $jugador->nombre }}</h1>
        <span class="suave">DNI {{ $jugador->dni }}
            @if ($jugador->fecha_nacimiento) · {{ fecha($jugador->fecha_nacimiento) }} ({{ $jugador->edad() }} años) @endif
        </span>
        <div style="margin-top:6px">
            @include('partials.seguro', ['tiene' => $tieneSeguro])
            @if ($deuda > 0)
                <span class="cartel mal">DEBE {{ pesos($deuda) }}</span>
            @else
                <span class="cartel ok">CUOTA AL DÍA</span>
            @endif
            @if ($jugador->estado === 'baja') <span class="cartel gris">DE BAJA</span> @endif
            @if ($jugador->exento) <span class="cartel azul">EXENTO DE CUOTA</span> @endif
            @if ((float) $jugador->descuento_pct > 0) <span class="cartel azul">{{ rtrim(rtrim(number_format($jugador->descuento_pct, 2, ',', ''), '0'), ',') }}% descuento</span> @endif
        </div>
        <div class="acciones" style="margin-top:8px">
            <form method="POST" action="{{ route('jugadores.foto.guardar', $jugador) }}" enctype="multipart/form-data" class="inline" id="form-foto">
                @csrf
                <label class="btn sec chico" style="margin:0">
                    {{ $jugador->foto ? 'Cambiar foto' : 'Subir foto' }}
                    <input type="file" name="foto" accept="image/*" capture="user" hidden onchange="this.form.submit()">
                </label>
            </form>
            <button type="button" class="btn sec chico" data-camara="{{ route('jugadores.foto.guardar', $jugador) }}">Sacar foto con la cámara</button>
            @admin
                @if ($jugador->foto)
                    <form method="POST" action="{{ route('jugadores.foto.quitar', $jugador) }}" class="inline" data-confirmar="¿Quitar la foto del jugador?">
                        @csrf @method('DELETE') <button class="btn peligro chico">Quitar foto</button>
                    </form>
                @endif
            @endadmin
        </div>
        </div>
    </div>
    <div class="acciones">
        <a class="btn" href="{{ route('pagos.create', $jugador) }}">Cobrar</a>
        <a class="btn sec" href="{{ route('jugadores.edit', $jugador) }}">Editar datos</a>
        <a class="btn sec" href="{{ route('jugadores.ficha', $jugador) }}" target="_blank">Ficha para imprimir</a>
        <a class="btn sec" href="{{ route('siniestros.create', ['jugador' => $jugador->id]) }}">Cargar siniestro</a>
        @admin
            <form method="POST" action="{{ route('jugadores.destroy', $jugador) }}" class="inline" data-confirmar="¿Eliminar definitivamente a este jugador? (si tiene recibos no se puede: dalo de baja)">
                @csrf @method('DELETE') <button class="btn peligro">Eliminar</button>
            </form>
        @endadmin
    </div>
</div>

<div class="grilla g2">
    {{-- ---------- Datos ---------- --}}
    <div class="panel">
        <h2>Datos</h2>
        <div class="fila">
            <div class="dato"><b>Dirección</b>{{ $jugador->direccion ?: '—' }} {{ $jugador->localidad ? '('.$jugador->localidad.')' : '' }}</div>
            <div class="dato"><b>Celular</b>{{ $jugador->telefono ?: '—' }}</div>
            <div class="dato"><b>Email</b>{{ $jugador->email ?: '—' }}</div>
        </div>
        <div class="dato"><b>Detalles</b><div class="texto-largo">{{ $jugador->detalles ?: '—' }}</div></div>
    </div>

    {{-- ---------- Tutores ---------- --}}
    <div class="panel">
        <h2>Padre / Madre / Tutor</h2>
        @forelse ($jugador->tutores as $t)
            <div style="padding:6px 0;border-bottom:1px solid var(--borde)">
                <b>{{ $t->pivot->relacion }}:</b> {{ $t->nombre_completo }}
                @if ($t->pivot->contacto_cobro) <span class="cartel azul">recibe recibos</span> @endif
                <div class="suave">
                    {{ $t->telefono ?: 'sin celular' }} @if ($t->email) · {{ $t->email }} @endif
                    @if ($t->dni) · DNI {{ $t->dni }} @endif
                    @if ($t->jugadores()->count() > 1) · <i>tutor de {{ $t->jugadores()->count() }} jugadores</i> @endif
                </div>
                <details>
                    <summary>Editar</summary>
                    <form method="POST" action="{{ route('jugadores.tutores.update', [$jugador, $t]) }}">
                        @csrf @method('PUT')
                        <div class="fila">
                            <div class="campo"><label>Relación</label><select name="relacion">
                                @foreach (\App\Models\Tutor::RELACIONES as $rel)<option @selected($t->pivot->relacion === $rel)>{{ $rel }}</option>@endforeach
                            </select></div>
                            <div class="campo"><label>Nombre</label><input type="text" name="nombre" value="{{ $t->nombre }}" required></div>
                            <div class="campo"><label>Apellido</label><input type="text" name="apellido" value="{{ $t->apellido }}"></div>
                            <div class="campo"><label>DNI</label><input type="text" name="dni" value="{{ $t->dni }}"></div>
                            <div class="campo"><label>Celular</label><input type="tel" name="telefono" value="{{ $t->telefono }}"></div>
                            <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $t->email }}"></div>
                        </div>
                        <label class="check"><input type="checkbox" name="contacto_cobro" value="1" @checked($t->pivot->contacto_cobro)> Le mandamos los recibos y avisos</label>
                        <div class="acciones" style="margin-top:8px"><button class="btn chico">Guardar</button></div>
                    </form>
                    <form method="POST" action="{{ route('jugadores.tutores.destroy', [$jugador, $t]) }}" data-confirmar="¿Quitar este tutor del jugador?" style="margin-top:6px">
                        @csrf @method('DELETE') <button class="btn peligro chico">Quitar del jugador</button>
                    </form>
                </details>
            </div>
        @empty
            <p class="suave">No tiene tutores cargados.</p>
        @endforelse
        <details>
            <summary>+ Agregar tutor</summary>
            <form method="POST" action="{{ route('jugadores.tutores.store', $jugador) }}">
                @csrf
                <div class="fila">
                    <div class="campo"><label>Relación</label><select name="relacion">
                        @foreach (\App\Models\Tutor::RELACIONES as $rel)<option>{{ $rel }}</option>@endforeach
                    </select></div>
                    <div class="campo"><label>Nombre *</label><input type="text" name="nombre" required></div>
                    <div class="campo"><label>Apellido</label><input type="text" name="apellido"></div>
                    <div class="campo"><label>DNI</label><input type="text" name="dni"></div>
                    <div class="campo"><label>Celular</label><input type="tel" name="telefono" placeholder="2914123456"></div>
                    <div class="campo"><label>Email</label><input type="email" name="email"></div>
                </div>
                <label class="check"><input type="checkbox" name="contacto_cobro" value="1"> Le mandamos los recibos y avisos</label>
                <p class="ayuda">Si ya existe un tutor con ese DNI o celular (por ejemplo, de un hermano), se vincula el mismo.</p>
                <button class="btn chico">Agregar</button>
            </form>
        </details>
    </div>
</div>

<div class="grilla g2">
    {{-- ---------- Actividades ---------- --}}
    <div class="panel">
        <h2>Actividades</h2>
        @forelse ($jugador->inscripciones as $i)
            <div style="padding:6px 0;border-bottom:1px solid var(--borde)">
                <b>{{ $i->descripcion() }}</b>
                @unless ($i->activa) <span class="cartel gris">inactiva</span> @endunless
                <span class="suave">· desde {{ fecha($i->fecha_alta) }}</span>
                @if ($i->monto_especial !== null) <span class="cartel azul">cuota especial {{ pesos($i->monto_especial) }}</span> @endif
                <details>
                    <summary>Editar</summary>
                    <form method="POST" action="{{ route('inscripciones.update', $i) }}">
                        @csrf @method('PUT')
                        <div class="fila">
                            <div class="campo"><label>Categoría</label><select name="categoria_id">
                                <option value="">—</option>
                                @foreach ($i->actividad->categorias as $c)
                                    <option value="{{ $c->id }}" @selected($i->categoria_id === $c->id)>{{ $c->nombre }}</option>
                                @endforeach
                            </select></div>
                            <div class="campo"><label>Fecha de alta</label><input type="date" name="fecha_alta" value="{{ $i->fecha_alta->format('Y-m-d') }}" required></div>
                            <div class="campo"><label>Cuota especial ($)</label><input type="number" step="0.01" min="0" name="monto_especial" value="{{ $i->monto_especial }}">
                                <div class="ayuda">Vacío = valor de la tabla. 0 = no paga esta actividad.</div></div>
                        </div>
                        <label class="check"><input type="checkbox" name="activa" value="1" @checked($i->activa)> Activa (genera cuota)</label>
                        <div style="margin-top:8px"><button class="btn chico">Guardar</button></div>
                    </form>
                    @admin
                        <form method="POST" action="{{ route('inscripciones.destroy', $i) }}" data-confirmar="¿Eliminar esta actividad del jugador?" style="margin-top:6px">
                            @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                        </form>
                    @endadmin
                </details>
            </div>
        @empty
            <p class="suave">No está inscripto en ninguna actividad.</p>
        @endforelse
        <details>
            <summary>+ Agregar actividad</summary>
            <form method="POST" action="{{ route('jugadores.inscripciones.store', $jugador) }}">
                @csrf
                <div class="fila">
                    <div class="campo"><label>Actividad *</label>
                        <select name="actividad_id" data-actividad="insc" required>
                            <option value="">—</option>
                            @foreach ($actividades as $a)<option value="{{ $a->id }}">{{ $a->nombre }}</option>@endforeach
                        </select></div>
                    <div class="campo"><label>Categoría</label>
                        <select name="categoria_id" data-categorias="insc">
                            <option value="">—</option>
                            @foreach ($actividades as $a)
                                @foreach ($a->categorias as $c)<option value="{{ $c->id }}" data-act="{{ $a->id }}">{{ $c->nombre }}</option>@endforeach
                            @endforeach
                        </select></div>
                    <div class="campo"><label>Fecha de alta</label><input type="date" name="fecha_alta" value="{{ now()->format('Y-m-d') }}" required></div>
                    <div class="campo"><label>Cuota especial ($)</label><input type="number" step="0.01" min="0" name="monto_especial"></div>
                </div>
                <button class="btn chico">Agregar</button>
            </form>
        </details>
    </div>

    {{-- ---------- Seguros ---------- --}}
    <div class="panel">
        <h2>Seguro @include('partials.seguro', ['tiene' => $tieneSeguro])</h2>
        @forelse ($jugador->polizas as $p)
            <div style="padding:6px 0;border-bottom:1px solid var(--borde)">
                <b>{{ $p->aseguradora->nombre }}</b> @if ($p->numero) · Póliza {{ $p->numero }} @endif
                <div>{{ fecha($p->desde) }} al {{ fecha($p->hasta) }}
                    @if ($p->estaVigente()) <span class="cartel ok">vigente</span>
                    @elseif ($p->hasta->isPast()) <span class="cartel gris">vencida</span>
                    @else <span class="cartel aviso">futura</span> @endif
                </div>
                @if ($p->notas)<div class="suave">{{ $p->notas }}</div>@endif
                <details>
                    <summary>Editar</summary>
                    <form method="POST" action="{{ route('polizas.update', $p) }}">
                        @csrf @method('PUT')
                        <div class="fila">
                            <div class="campo"><label>Aseguradora</label><select name="aseguradora_id">
                                @foreach ($aseguradoras as $a)<option value="{{ $a->id }}" @selected($p->aseguradora_id === $a->id)>{{ $a->nombre }}</option>@endforeach
                            </select></div>
                            <div class="campo"><label>N° póliza</label><input type="text" name="numero" value="{{ $p->numero }}"></div>
                            <div class="campo"><label>Desde</label><input type="date" name="desde" value="{{ $p->desde->format('Y-m-d') }}" required></div>
                            <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="{{ $p->hasta->format('Y-m-d') }}" required></div>
                        </div>
                        <div class="campo"><label>Notas</label><input type="text" name="notas" value="{{ $p->notas }}"></div>
                        <button class="btn chico">Guardar</button>
                    </form>
                    @admin
                        <form method="POST" action="{{ route('polizas.destroy', $p) }}" data-confirmar="¿Eliminar esta póliza?" style="margin-top:6px">
                            @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                        </form>
                    @endadmin
                </details>
            </div>
        @empty
            <p class="suave">No tiene pólizas cargadas.</p>
        @endforelse
        <details @if (! $tieneSeguro) open @endif>
            <summary>+ Cargar póliza / renovación</summary>
            <form method="POST" action="{{ route('jugadores.polizas.store', $jugador) }}">
                @csrf
                <div class="fila">
                    <div class="campo"><label>Aseguradora *</label><select name="aseguradora_id" required>
                        <option value="">—</option>
                        @foreach ($aseguradoras as $a)<option value="{{ $a->id }}">{{ $a->nombre }}</option>@endforeach
                    </select></div>
                    <div class="campo"><label>N° póliza</label><input type="text" name="numero"></div>
                    <div class="campo"><label>Desde *</label><input type="date" name="desde" required></div>
                    <div class="campo"><label>Hasta *</label><input type="date" name="hasta" required></div>
                </div>
                <div class="campo"><label>Notas</label><input type="text" name="notas"></div>
                <button class="btn chico">Guardar póliza</button>
            </form>
        </details>
    </div>
</div>

{{-- ---------- Estado de cuenta ---------- --}}
<div class="panel">
    <h2>
        <span>Estado de cuenta</span>
        <span class="acciones">
            @if ($linkDeuda)
                <a class="btn wsp chico" href="{{ $linkDeuda }}" target="_blank">WhatsApp deuda a {{ $contacto->nombre }}</a>
            @elseif ($deuda > 0)
                <span class="suave">(sin celular de tutor para WhatsApp)</span>
            @endif
            <a class="btn chico" href="{{ route('pagos.create', $jugador) }}">Cobrar</a>
        </span>
    </h2>
    <div class="tabla-env"><table>
        <thead><tr><th>Período</th><th>Concepto</th><th class="num">Monto</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th>@admin<th></th>@endadmin</tr></thead>
        <tbody>
        @forelse ($jugador->cuotas->sortByDesc('periodo') as $c)
            <tr>
                <td>{{ $c->periodoTexto() }}</td>
                <td>{{ $c->concepto }}</td>
                <td class="num">{{ pesos($c->monto) }}</td>
                <td class="num">{{ pesos($c->pagado) }}</td>
                <td class="num"><b>{{ pesos($c->saldo()) }}</b></td>
                <td>
                    @switch($c->estado())
                        @case('pagada') <span class="cartel ok">pagada</span> @break
                        @case('parcial') <span class="cartel aviso">parcial</span> @break
                        @default <span class="cartel mal">pendiente</span>
                    @endswitch
                </td>
                @admin
                    <td>@if ((float) $c->pagado == 0)
                        <form method="POST" action="{{ route('cuotas.destroy', $c) }}" data-confirmar="¿Eliminar este cargo?">@csrf @method('DELETE')<button class="btn peligro chico">×</button></form>
                    @endif</td>
                @endadmin
            </tr>
        @empty
            <tr><td colspan="7" class="suave">Sin cuotas generadas.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">Deuda total</td><td class="num">{{ pesos($deuda) }}</td><td colspan="2"></td></tr></tfoot>
    </table></div>
    <details>
        <summary>+ Agregar cargo manual (matrícula, cuota atrasada, ajuste)</summary>
        <form method="POST" action="{{ route('cuotas.manual', $jugador) }}" class="filtros">
            @csrf
            <div><label>Período</label><input type="month" name="periodo" value="{{ now()->format('Y-m') }}" required></div>
            <div style="flex:1"><label>Concepto</label><input type="text" name="concepto" placeholder="Matrícula 2027" required></div>
            <div><label>Monto</label><input type="number" step="0.01" min="0.01" name="monto" required></div>
            <div><button class="btn chico">Agregar</button></div>
        </form>
    </details>

    <h3 style="margin-top:16px">Pagos (ingresos)</h3>
    <div class="tabla-env"><table>
        <thead><tr><th>Recibo</th><th>Fecha</th><th>Medio</th><th class="num">Monto</th><th></th></tr></thead>
        <tbody>
        @forelse ($jugador->pagos as $p)
            <tr class="{{ $p->anulado ? 'anulado' : '' }}">
                <td><a href="{{ route('pagos.show', $p) }}">N° {{ $p->numeroFormateado() }}</a></td>
                <td>{{ fecha($p->fecha) }}</td>
                <td>{{ \App\Models\Pago::MEDIOS[$p->medio] ?? $p->medio }}</td>
                <td class="num">{{ pesos($p->monto) }}</td>
                <td>@if ($p->anulado) <span class="cartel gris">anulado</span> @endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="suave">Sin pagos registrados.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@if ($jugador->siniestros->count())
    <div class="panel">
        <h2>Siniestros</h2>
        @foreach ($jugador->siniestros as $s)
            <div><a href="{{ route('siniestros.show', $s) }}">{{ fecha($s->fecha) }} – {{ \Illuminate\Support\Str::limit($s->detalle, 80) }}</a>
                <span class="cartel {{ $s->estaAbierto() ? 'aviso' : 'gris' }}">{{ $s->estadoNombre() }}</span></div>
        @endforeach
    </div>
@endif
@endsection
