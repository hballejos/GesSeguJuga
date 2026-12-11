@extends('layouts.app')
@section('titulo', 'Recibo N° '.$pago->numeroFormateado())

@section('contenido')
<div class="encabezado">
    <div>
        <h1>Recibo N° {{ $pago->numeroFormateado() }} @if ($pago->anulado)<span class="cartel mal">ANULADO</span>@endif</h1>
        <span class="suave">{{ $pago->jugador->nombre_completo }} · {{ fecha($pago->fecha) }} · cobró {{ $pago->usuario?->name ?? '—' }}</span>
    </div>
    <div class="acciones">
        <a class="btn sec" href="{{ $pago->linkPublico() }}" target="_blank">Ver / imprimir recibo</a>
        <a class="btn sec" href="{{ route('jugadores.show', $pago->jugador) }}">Ficha del jugador</a>
    </div>
</div>

@if ($pago->anulado)
    <div class="alerta mal">Anulado el {{ fecha($pago->anulado_at, 'd/m/Y H:i') }}. Motivo: {{ $pago->motivo_anulacion }}</div>
@endif

<div class="grilla g2">
    <div class="panel">
        <h2>Detalle</h2>
        <table>
            <tbody>
            @foreach ($pago->cuotas as $c)
                <tr><td>{{ $c->concepto }} – {{ $c->periodoTexto() }}</td><td class="num">{{ pesos($c->pivot->monto) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>Total</td><td class="num">{{ pesos($pago->monto) }}</td></tr></tfoot>
        </table>
        <p><b>Medio:</b> {{ \App\Models\Pago::MEDIOS[$pago->medio] ?? $pago->medio }}
            @if ($pago->referencia) · <b>Referencia:</b> {{ $pago->referencia }} @endif</p>

        <h3 style="margin-top:14px">Comprobante</h3>
        @include('partials.adjuntos', ['adjuntos' => $pago->adjuntos])
        <details @if ($pago->medio === 'transferencia' && $pago->adjuntos->isEmpty()) open @endif>
            <summary>+ Adjuntar comprobante</summary>
            @include('partials.subir', ['tipo' => 'pago', 'id' => $pago->id, 'tipoDefecto' => 'Comprobante de transferencia'])
        </details>
        <p class="ayuda">El comprobante es interno: no se muestra en el recibo que se manda por WhatsApp.</p>
    </div>

    <div class="panel">
        <h2>Enviar recibo por WhatsApp</h2>
        @php($contactos = $pago->jugador->tutores)
        @forelse ($contactos as $t)
            @if (wa_numero($t->telefono))
                <p><a class="btn wsp" target="_blank" href="{{ wa_link($t->telefono, plantilla(cfg('mensaje_recibo', ''), ['tutor' => $t->nombre, 'jugador' => $pago->jugador->nombre.' '.$pago->jugador->apellido, 'numero' => $pago->numeroFormateado(), 'monto' => pesos($pago->monto), 'link' => $pago->linkPublico()])) }}">
                    Enviar a {{ $t->pivot->relacion }}: {{ $t->nombre }} ({{ $t->telefono }})</a></p>
            @else
                <p class="suave">{{ $t->pivot->relacion }} {{ $t->nombre }}: sin celular cargado.</p>
            @endif
        @empty
            <p class="suave">El jugador no tiene tutores cargados.</p>
        @endforelse
        @if (wa_numero($pago->jugador->telefono))
            <p><a class="btn wsp sec" style="background:#fff;color:#1fa855" target="_blank" href="{{ wa_link($pago->jugador->telefono, plantilla(cfg('mensaje_recibo', ''), ['tutor' => $pago->jugador->nombre, 'jugador' => $pago->jugador->nombre.' '.$pago->jugador->apellido, 'numero' => $pago->numeroFormateado(), 'monto' => pesos($pago->monto), 'link' => $pago->linkPublico()])) }}">
                Enviar al jugador ({{ $pago->jugador->telefono }})</a></p>
        @endif
        <p class="ayuda">Se abre WhatsApp con el mensaje y el link del recibo listos; solo hay que tocar "Enviar".</p>
    </div>
</div>

@can('cuotas.anular')
    @unless ($pago->anulado)
        <div class="panel">
            <h2>Anular recibo</h2>
            <form method="POST" action="{{ route('pagos.anular', $pago) }}" class="filtros" data-confirmar="¿Anular el recibo N° {{ $pago->numeroFormateado() }}? Las cuotas vuelven a quedar pendientes.">
                @csrf
                <div style="flex:1"><label>Motivo</label><input type="text" name="motivo" required placeholder="Ej.: se cargó al jugador equivocado"></div>
                <div><button class="btn peligro">Anular</button></div>
            </form>
        </div>
    @endunless
@endcan
@endsection
