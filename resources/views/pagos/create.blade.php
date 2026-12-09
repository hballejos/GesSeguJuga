@extends('layouts.app')
@section('titulo', 'Cobrar a '.$jugador->nombre_completo)

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Cobrar: {{ $jugador->apellido }}, {{ $jugador->nombre }}</h1>
        <span class="suave">DNI {{ $jugador->dni }}</span>
    </div>
    <div class="acciones"><a class="btn sec" href="{{ route('jugadores.show', $jugador) }}">Ver ficha</a></div>
</div>

@if ($pendientes->isEmpty())
    <div class="alerta ok">No tiene cuotas pendientes. Si necesitás cobrar algo extra (matrícula, etc.), agregalo como cargo manual desde la
        <a href="{{ route('jugadores.show', $jugador) }}">ficha del jugador</a>.</div>
@else
<form method="POST" action="{{ route('pagos.store', $jugador) }}" id="form-cobro" enctype="multipart/form-data">
    @csrf
    <div class="panel">
        <h2><span>Cuotas pendientes</span> <button type="button" class="btn sec chico" id="pagar-todo">Pagar todo</button></h2>
        <div class="tabla-env"><table>
            <thead><tr><th>Período</th><th>Concepto</th><th class="num">Saldo</th><th class="num" style="width:200px">Importe a cobrar</th></tr></thead>
            <tbody>
            @foreach ($pendientes as $c)
                <tr>
                    <td>{{ $c->periodoTexto() }}</td>
                    <td>{{ $c->concepto }} @if ((float) $c->pagado > 0)<span class="cartel aviso">pagó {{ pesos($c->pagado) }}</span>@endif</td>
                    <td class="num">{{ pesos($c->saldo()) }}</td>
                    <td class="num">
                        <div class="acciones" style="justify-content:flex-end;flex-wrap:nowrap">
                            <input type="number" step="0.01" min="0" max="{{ $c->saldo() }}" name="importes[{{ $c->id }}]" id="imp-{{ $c->id }}"
                                   data-saldo="{{ number_format($c->saldo(), 2, '.', '') }}" value="{{ old('importes.'.$c->id) }}" style="max-width:120px">
                            <button type="button" class="btn sec chico" data-llenar="imp-{{ $c->id }}">Todo</button>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="3">Total a cobrar</td><td class="num" id="total-cobro" style="font-size:18px">$ 0,00</td></tr></tfoot>
        </table></div>
        <p class="ayuda">Se puede cobrar una parte de una cuota (pago parcial): el saldo queda pendiente.</p>
    </div>

    <div class="panel">
        <h2>Forma de pago</h2>
        <div class="fila">
            <div class="campo">
                <label>Medio *</label>
                @foreach (\App\Models\Pago::MEDIOS as $k => $v)
                    <label class="check" style="font-size:16px;margin:6px 0"><input type="radio" name="medio" value="{{ $k }}" @checked(old('medio', 'efectivo') === $k) required> {{ $v }}</label>
                @endforeach
            </div>
            <div class="campo" id="campo-referencia"><label>N° de operación / referencia *</label>
                <input type="text" name="referencia" value="{{ old('referencia') }}" placeholder="Ej.: comprobante 123456 – cuenta de la madre">
                <div class="ayuda">Para poder controlarla contra el extracto del banco.</div>
                <label style="margin-top:10px">Comprobante de la transferencia</label>
                <input type="file" name="archivos[]" accept="image/*,.pdf" multiple>
                <div class="ayuda">Captura o PDF del comprobante (opcional). Se puede agregar después desde el recibo.</div></div>
            <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ old('fecha', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></div>
        </div>
        <button class="btn" style="font-size:16px">Registrar cobro y generar recibo</button>
    </div>
</form>
@endif
@endsection
