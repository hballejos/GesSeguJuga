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
