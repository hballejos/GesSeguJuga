{{-- Hoja para imprimir o guardar en PDF, con el encabezado del club.
     Secciones: titulo (pestaña), encabezado (título a la derecha), contenido. Opcional: $apaisada = true --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ \App\Support\Marca::nombreClub() }}</title>
    @php($c = \App\Support\Marca::colores())
    @php($logo = \App\Support\Marca::logoClub())
    <style>
        *{box-sizing:border-box}
        body{font:13px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2933;background:#eef1f4;margin:0;padding:16px}
        .hoja{max-width:{{ ($apaisada ?? false) ? '1100px' : '800px' }};margin:0 auto;background:#fff;border:1px solid #dde3ea;border-top:6px solid {{ $c['primario'] }};border-radius:8px;padding:26px 30px}
        .cab{display:flex;align-items:center;gap:14px;border-bottom:2px solid {{ $c['lateral'] }};padding-bottom:12px;margin-bottom:16px}
        .cab img{width:62px;height:62px;object-fit:contain}
        .cab h1{font-size:19px;margin:0;color:{{ $c['lateral'] }}}
        .cab .tit{margin-left:auto;text-align:right;font-weight:700;font-size:15px;text-transform:uppercase;letter-spacing:.04em}
        .cab .tit small{display:block;font-weight:400;font-size:12px;text-transform:none;letter-spacing:0;color:#616e7c}
        h2{font-size:13px;text-transform:uppercase;letter-spacing:.05em;color:{{ $c['lateral'] }};border-bottom:1px solid #dde3ea;padding-bottom:3px;margin:18px 0 8px}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px 16px}
        .grid div b{display:block;font-size:10.5px;color:#616e7c;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
        table{width:100%;border-collapse:collapse} td,th{border:1px solid #dde3ea;padding:5px 7px;text-align:left;vertical-align:top} th{background:#f3f5f8;font-size:10.5px;text-transform:uppercase}
        td.num,th.num{text-align:right} tfoot td{font-weight:700;background:#f8f9fb}
        .suave{color:#616e7c}
        .firmas{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:46px}
        .firmas div{border-top:1px solid #1f2933;padding-top:4px;text-align:center;font-size:11.5px;color:#616e7c}
        .pie{margin-top:22px;font-size:10.5px;color:#9aa5b1;text-align:center}
        .btn{display:inline-block;margin:0 6px 12px 0;padding:8px 14px;border-radius:6px;background:{{ $c['primario'] }};color:{{ $c['primario_texto'] }};border:0;font:inherit;cursor:pointer;text-decoration:none}
        .btn.sec{background:#fff;color:#1f2933;border:1px solid #c9d1da}
        @stack('estilos')
        @media print{body{background:#fff;padding:0}.hoja{max-width:none;border:0;border-top:6px solid {{ $c['primario'] }};padding:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-imprimir{display:none}
            @page{margin:12mm; size: {{ ($apaisada ?? false) ? 'A4 landscape' : 'A4' }}} tr{page-break-inside:avoid}}
    </style>
</head>
<body>
<div class="hoja">
    <p class="no-imprimir"><button class="btn" onclick="window.print()">Imprimir / guardar PDF</button>@yield('botones')</p>
    <div class="cab">
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
            <div class="suave">{{ cfg('direccion_club') }} @if (cfg('telefono_club')) · Tel. {{ cfg('telefono_club') }} @endif @if (cfg('email_club')) · {{ cfg('email_club') }} @endif</div>
        </div>
        <div class="tit">@yield('encabezado')<small>{{ now()->format('d/m/Y') }}</small></div>
    </div>
    @yield('contenido')
    <div class="pie">{{ \App\Support\Marca::SISTEMA }} · HB Tecnología</div>
</div>
</body>
</html>
