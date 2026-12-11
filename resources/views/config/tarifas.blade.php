@extends('layouts.app')
@section('titulo', 'Valores de cuota')

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Valores de cuota</h1>
        <span class="suave">Cada actividad puede tener un valor general, por rango de edad o por categoría.</span>
    </div>
</div>

<div class="alerta aviso">
    <b>Cómo se elige el valor:</b> primero se busca una tarifa de la <b>categoría</b> del jugador; si no hay, una por <b>rango de edad</b>
    (edad cumplida al inicio del mes); si no, la <b>general</b> de la actividad. Siempre se toma la más reciente que ya esté vigente.
    Después se aplica el descuento del jugador. Los jugadores marcados como exentos no generan cuota.
    Para un aumento, cargá una tarifa nueva con la fecha desde la que rige: las cuotas ya generadas no cambian.
</div>

<div class="panel">
    <h2>Nueva tarifa</h2>
    <form method="POST" action="{{ route('tarifas.store') }}">
        @csrf
        <div class="fila">
            <div class="campo"><label>Actividad *</label>
                <select name="actividad_id" data-actividad="t" required>
                    <option value="">—</option>
                    @foreach ($actividades as $a)<option value="{{ $a->id }}" @selected(old('actividad_id') == $a->id)>{{ $a->nombre }}</option>@endforeach
                </select></div>
            <div class="campo"><label>Se aplica a</label>
                <select name="aplica">
                    <option value="general" @selected(old('aplica') === 'general')>Todos (general)</option>
                    <option value="edad" @selected(old('aplica') === 'edad')>Rango de edad</option>
                    <option value="categoria" @selected(old('aplica') === 'categoria')>Una categoría</option>
                </select></div>
            <div class="campo" data-aplica="categoria"><label>Categoría</label>
                <select name="categoria_id" data-categorias="t">
                    <option value="">—</option>
                    @foreach ($actividades as $a)
                        @foreach ($a->categorias as $c)<option value="{{ $c->id }}" data-act="{{ $a->id }}">{{ $c->nombre }}</option>@endforeach
                    @endforeach
                </select></div>
            <div class="campo" data-aplica="edad"><label>Edad desde</label><input type="number" min="0" max="120" name="edad_desde" value="{{ old('edad_desde') }}"></div>
            <div class="campo" data-aplica="edad"><label>Edad hasta</label><input type="number" min="0" max="120" name="edad_hasta" value="{{ old('edad_hasta') }}"></div>
            <div class="campo"><label>Monto mensual *</label><input type="number" step="0.01" min="0" name="monto" value="{{ old('monto') }}" required>
                <div class="ayuda">Monto 0 = no paga.</div></div>
            <div class="campo"><label>Vigente desde *</label><input type="date" name="vigente_desde" value="{{ old('vigente_desde', now()->startOfMonth()->format('Y-m-d')) }}" required></div>
        </div>
        <button class="btn">Guardar tarifa</button>
    </form>
</div>

<div class="grilla g2">
    {{-- ---------- Mismo valor para varias categorías ---------- --}}
    <form method="POST" action="{{ route('tarifas.varias') }}" class="panel" id="form-varias">
        @csrf
        <h2>Mismo valor para varias categorías</h2>
        <p class="ayuda" style="margin-top:0">Por ejemplo, "Escuelita 2016" a "Escuelita 2019" valen lo mismo: marcalas todas y cargá el valor una sola vez.</p>
        <div class="lista-checks">
            @foreach ($actividades as $a)
                <div class="grupo-checks">
                    <label class="check"><input type="checkbox" data-todos="v{{ $a->id }}"> <b>{{ $a->nombre }}</b></label>
                    <label class="check"><input type="checkbox" name="generales[]" value="{{ $a->id }}" data-grupo="v{{ $a->id }}"> General de {{ $a->nombre }}</label>
                    @foreach ($a->categorias as $c)
                        <label class="check"><input type="checkbox" name="categorias[]" value="{{ $c->id }}" data-grupo="v{{ $a->id }}"> {{ $c->nombre }}</label>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="fila" style="margin-top:10px">
            <div class="campo"><label>Monto mensual *</label><input type="number" step="0.01" min="0" name="monto" required></div>
            <div class="campo"><label>Vigente desde *</label><input type="date" name="vigente_desde" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required></div>
        </div>
        <button class="btn">Cargar a <span data-contador="form-varias">0</span> seleccionadas</button>
    </form>

    {{-- ---------- Aumento por porcentaje ---------- --}}
    <form method="POST" action="{{ route('tarifas.aumento') }}" class="panel" id="form-aumento" data-confirmar="¿Aplicar el aumento a los valores marcados?">
        @csrf
        <h2>Aumento por porcentaje (inflación)</h2>
        @if ($actuales->isEmpty())
            <p class="suave">Todavía no hay valores cargados.</p>
        @else
            <div class="fila">
                <div class="campo"><label>Aumento %</label><input type="number" step="0.01" min="-90" max="1000" name="porcentaje" id="aum-pct" value="{{ old('porcentaje') }}" required placeholder="Ej. 7,5"></div>
                <div class="campo"><label>Redondear hacia arriba a</label>
                    <select name="redondeo" id="aum-red">
                        <option value="0">Sin redondeo</option><option value="1">$ 1</option><option value="10">$ 10</option>
                        <option value="50">$ 50</option><option value="100" selected>$ 100</option><option value="500">$ 500</option><option value="1000">$ 1.000</option>
                    </select></div>
                <div class="campo"><label>Vigente desde *</label><input type="date" name="vigente_desde" value="{{ now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d') }}" required></div>
            </div>
            <div class="tabla-env" style="max-height:340px;overflow:auto"><table>
                <thead><tr><th><input type="checkbox" data-todos="aum" checked></th><th>Actividad</th><th>Se aplica a</th><th class="num">Actual</th><th class="num">Nuevo</th></tr></thead>
                <tbody>
                @foreach ($actuales as $t)
                    <tr>
                        <td><input type="checkbox" name="tarifas[]" value="{{ $t->id }}" data-grupo="aum" checked></td>
                        <td>{{ $t->actividad?->nombre }}</td>
                        <td>{{ $t->aplicaA() }} @if ($t->vigente_desde->isFuture()) <span class="cartel aviso">desde {{ fecha($t->vigente_desde) }}</span> @endif</td>
                        <td class="num">{{ pesos($t->monto) }}</td>
                        <td class="num"><b data-nuevo="{{ (float) $t->monto }}">—</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <p class="ayuda">Se crean valores nuevos desde la fecha elegida; las cuotas ya generadas no cambian.</p>
            <button class="btn">Aplicar aumento a <span data-contador="form-aumento">{{ $actuales->count() }}</span></button>
        @endif
    </form>
</div>

@push('scripts')
<script>
  (function () {
    var pct = document.getElementById('aum-pct'), red = document.getElementById('aum-red');
    if (!pct) return;
    var fmt = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', minimumFractionDigits: 0, maximumFractionDigits: 2 });
    var calcular = function () {
      var p = parseFloat(String(pct.value).replace(',', '.')), r = parseInt(red.value, 10);
      document.querySelectorAll('[data-nuevo]').forEach(function (b) {
        if (isNaN(p)) { b.textContent = '—'; return; }
        var n = Math.round(parseFloat(b.getAttribute('data-nuevo')) * (1 + p / 100) * 100) / 100;
        if (r > 0) n = Math.ceil(n / r) * r;
        b.textContent = fmt.format(n);
      });
    };
    pct.addEventListener('input', calcular); red.addEventListener('change', calcular); calcular();
  })();
</script>
@endpush

@foreach ($actividades as $a)
    <div class="panel">
        <h2>{{ $a->nombre }}</h2>
        @if ($a->tarifas->isEmpty())
            <p class="alerta mal" style="margin:0">Sin tarifas: los jugadores de {{ $a->nombre }} no van a generar cuota.</p>
        @else
            <div class="tabla-env"><table>
                <thead><tr><th>Se aplica a</th><th>Vigente desde</th><th class="num">Monto</th><th></th></tr></thead>
                <tbody>
                @foreach ($a->tarifas as $t)
                    <tr>
                        <td>{{ $t->aplicaA() }}</td>
                        <td>{{ fecha($t->vigente_desde) }}</td>
                        <td class="num">{{ pesos($t->monto) }}</td>
                        <td class="num">
                            <form method="POST" action="{{ route('tarifas.destroy', $t) }}" data-confirmar="¿Eliminar esta tarifa?">
                                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endforeach
@endsection
