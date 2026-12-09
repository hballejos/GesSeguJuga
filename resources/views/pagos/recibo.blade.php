<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Recibo N° {{ $pago->numeroFormateado() }} · {{ \App\Support\Marca::nombreClub() }}</title>
    @php($c = \App\Support\Marca::colores())
    @php($logo = \App\Support\Marca::logoClub())
    <style>
        body{font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2933;background:#eef1f4;margin:0;padding:16px}
        .recibo{position:relative;overflow:hidden;max-width:620px;margin:0 auto;background:#fff;border:1px solid #dde3ea;border-top:6px solid {{ $c['primario'] }};border-radius:8px;padding:24px}
        .marca-agua{position:absolute;left:50%;top:55%;width:62%;max-width:380px;transform:translate(-50%,-50%);opacity:.07;pointer-events:none;z-index:0}
        .recibo>*:not(.marca-agua){position:relative;z-index:1}
        .cab{display:flex;justify-content:space-between;gap:12px;border-bottom:2px solid {{ $c['lateral'] }};padding-bottom:12px;margin-bottom:14px}
        .club{display:flex;gap:12px;align-items:center}
        .club img{width:64px;height:64px;object-fit:contain}
        h1{font-size:20px;margin:0;color:{{ $c['lateral'] }}} .num{font-size:18px;font-weight:700;text-align:right;white-space:nowrap}
        table{width:100%;border-collapse:collapse;margin:12px 0} td{padding:7px 4px;border-bottom:1px solid #e4e8ee}
        td.m{text-align:right;white-space:nowrap} tfoot td{font-weight:700;font-size:16px;border-top:2px solid {{ $c['lateral'] }}}
        .suave{color:#616e7c} .anulado{color:#c5221f;font-weight:800;font-size:22px;text-align:center;border:3px solid #c5221f;padding:6px;margin:10px 0}
        .btn{display:inline-block;margin-top:14px;padding:8px 14px;border-radius:6px;background:{{ $c['primario'] }};color:{{ $c['primario_texto'] }};text-decoration:none;border:0;font:inherit;cursor:pointer}
        @media print{body{background:#fff;padding:0}.recibo{border:0;border-top:6px solid {{ $c['primario'] }};-webkit-print-color-adjust:exact;print-color-adjust:exact}.btn{display:none}}
    </style>
</head>
<body>
<div class="recibo">
    @if ($logo)<img src="{{ $logo }}" alt="" class="marca-agua">@endif

    <div class="cab">
        <div class="club">
            @if ($logo)<img src="{{ $logo }}" alt="Logo de {{ \App\Support\Marca::nombreClub() }}">@endif
            <div>
                <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
                <div class="suave">
                    {{ cfg('direccion_club') }}
                    @if (cfg('telefono_club')) · Tel. {{ cfg('telefono_club') }} @endif
                    @if (cfg('email_club'))<br>{{ cfg('email_club') }} @endif
                    @if (cfg('cuit_club'))<br>CUIT {{ cfg('cuit_club') }} @endif
                </div>
            </div>
        </div>
        <div class="num">RECIBO<br>N° {{ $pago->numeroFormateado() }}<div class="suave" style="font-size:13px;font-weight:400">{{ fecha($pago->fecha) }}</div></div>
    </div>

    @if ($pago->anulado)<div class="anulado">RECIBO ANULADO</div>@endif

    <p>Recibimos el pago correspondiente a <b>{{ $pago->jugador->apellido }}, {{ $pago->jugador->nombre }}</b> (DNI {{ $pago->jugador->dni }}) por los siguientes conceptos:</p>
    <table>
        <tbody>
        @foreach ($pago->cuotas as $cu)
            <tr><td>{{ $cu->concepto }} – {{ $cu->periodoTexto() }}@if ((float) $cu->pivot->monto < (float) $cu->monto) <span class="suave">(pago parcial)</span>@endif</td>
                <td class="m">{{ pesos($cu->pivot->monto) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>TOTAL</td><td class="m">{{ pesos($pago->monto) }}</td></tr></tfoot>
    </table>
    <p>Forma de pago: <b>{{ \App\Models\Pago::MEDIOS[$pago->medio] ?? $pago->medio }}</b>
        @if ($pago->referencia) – Ref.: {{ $pago->referencia }} @endif</p>
    <p class="suave" style="font-size:12px">Comprobante interno del club. No válido como factura.</p>
    <button class="btn" onclick="window.print()">Imprimir / guardar PDF</button>
</div>
</body>
</html>
