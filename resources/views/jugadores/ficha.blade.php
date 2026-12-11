<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ficha – {{ $jugador->nombre_completo }} · {{ \App\Support\Marca::nombreClub() }}</title>
    @php($c = \App\Support\Marca::colores())
    @php($logo = \App\Support\Marca::logoClub())
    <style>
        *{box-sizing:border-box}
        body{font:13px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2933;background:#eef1f4;margin:0;padding:16px}
        .hoja{max-width:800px;margin:0 auto;background:#fff;border:1px solid #dde3ea;border-top:6px solid {{ $c['primario'] }};border-radius:8px;padding:26px 30px}
        .cab{display:flex;align-items:center;gap:14px;border-bottom:2px solid {{ $c['lateral'] }};padding-bottom:12px;margin-bottom:16px}
        .cab img{width:62px;height:62px;object-fit:contain}
        .cab h1{font-size:19px;margin:0;color:{{ $c['lateral'] }}}
        .cab .tit{margin-left:auto;text-align:right;font-weight:700;font-size:15px;text-transform:uppercase;letter-spacing:.04em}
        .principal{display:flex;gap:20px;margin-bottom:6px}
        .foto{width:140px;height:170px;border:1px solid #c9d1da;border-radius:6px;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#9aa5b1;font-size:12px;text-align:center}
        .foto img{width:100%;height:100%;object-fit:cover}
        .nombre{font-size:22px;font-weight:800;margin:0 0 2px}
        h2{font-size:13px;text-transform:uppercase;letter-spacing:.05em;color:{{ $c['lateral'] }};border-bottom:1px solid #dde3ea;padding-bottom:3px;margin:18px 0 8px}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px 16px}
        .grid div b{display:block;font-size:10.5px;color:#616e7c;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
        table{width:100%;border-collapse:collapse} td,th{border:1px solid #dde3ea;padding:6px 8px;text-align:left} th{background:#f3f5f8;font-size:11px;text-transform:uppercase}
        .seguro{display:inline-block;padding:3px 10px;border-radius:999px;font-weight:700;font-size:12px}
        .ok{background:#e6f4ea;color:#1e8e3e} .mal{background:#fce8e6;color:#c5221f}
        .obs{white-space:pre-wrap;border:1px solid #dde3ea;border-radius:6px;padding:8px 10px;min-height:56px}
        .firmas{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:46px}
        .firmas div{border-top:1px solid #1f2933;padding-top:4px;text-align:center;font-size:11.5px;color:#616e7c}
        .pie{margin-top:22px;font-size:10.5px;color:#9aa5b1;text-align:center}
        .btn{display:inline-block;margin-bottom:12px;padding:8px 14px;border-radius:6px;background:{{ $c['primario'] }};color:{{ $c['primario_texto'] }};border:0;font:inherit;cursor:pointer}
        @media print{body{background:#fff;padding:0}.hoja{border:0;border-top:6px solid {{ $c['primario'] }};padding:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-imprimir{display:none}@page{margin:14mm}}
    </style>
</head>
<body>
<div class="hoja">
    <p class="no-imprimir"><button class="btn" onclick="window.print()">Imprimir / guardar PDF</button></p>

    <div class="cab">
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <h1>{{ \App\Support\Marca::nombreClub() }}</h1>
            <div style="color:#616e7c">{{ cfg('direccion_club') }} @if (cfg('telefono_club')) · Tel. {{ cfg('telefono_club') }} @endif</div>
        </div>
        <div class="tit">Ficha del jugador<div style="font-weight:400;font-size:12px;text-transform:none;letter-spacing:0;color:#616e7c">{{ now()->format('d/m/Y') }}</div></div>
    </div>

    <div class="principal">
        <div class="foto">
            @if ($jugador->fotoUrl())<img src="{{ $jugador->fotoUrl() }}" alt="">@else Sin foto @endif
        </div>
        <div style="flex:1">
            <p class="nombre">{{ $jugador->apellido }}, {{ $jugador->nombre }}</p>
            <div style="margin-bottom:10px">
                @if ($coberturas->isNotEmpty())
                    @foreach ($coberturas as $c)
                        <span class="seguro ok">CON SEGURO · {{ $c->nombrePoliza() }} · desde {{ fecha($c->alta) }}</span>
                    @endforeach
                @else
                    <span class="seguro mal">{{ $seguro['texto'] }}</span>
                @endif
                @if ($jugador->estado === 'baja') <span class="seguro mal">DE BAJA</span> @endif
            </div>
            <div class="grid">
                <div><b>DNI</b>{{ $jugador->dni }}</div>
                <div><b>Fecha de nacimiento</b>{{ fecha($jugador->fecha_nacimiento) ?: '—' }}@if ($jugador->edad() !== null) ({{ $jugador->edad() }} años)@endif</div>
                <div><b>Sexo</b>{{ ['F' => 'Femenino', 'M' => 'Masculino', 'X' => 'X'][$jugador->sexo] ?? '—' }}</div>
                <div style="grid-column:span 2"><b>Domicilio</b>{{ $jugador->direccion ?: '—' }} {{ $jugador->localidad ? '– '.$jugador->localidad : '' }}</div>
                <div><b>Celular</b>{{ $jugador->telefono ?: '—' }}</div>
                <div style="grid-column:span 3"><b>Email</b>{{ $jugador->email ?: '—' }}</div>
            </div>
        </div>
    </div>

    <h2>Actividades</h2>
    @if ($jugador->inscripciones->isEmpty())
        <p style="color:#616e7c">Sin actividades.</p>
    @else
        <table>
            <thead><tr><th>Actividad</th><th>Categoría</th><th>Desde</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($jugador->inscripciones as $i)
                <tr><td>{{ $i->actividad->nombre }}</td><td>{{ $i->categoria?->nombre ?? '—' }}</td><td>{{ fecha($i->fecha_alta) }}</td><td>{{ $i->activa ? 'Activa' : 'Inactiva' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Seguro</h2>
    @forelse ($coberturas as $c)
        <div class="grid">
            <div><b>Aseguradora</b>{{ $c->poliza?->aseguradora?->nombre ?? $c->aseguradora?->nombre }}</div>
            <div><b>Póliza</b>{{ $c->poliza?->nombre ?? '—' }} @if ($c->poliza?->numero ?? $c->numero) (N° {{ $c->poliza?->numero ?? $c->numero }}) @endif</div>
            <div><b>Asegurado desde</b>{{ fecha($c->alta) }}</div>
        </div>
    @empty
        <p style="color:#c5221f">{{ $seguro['texto'] === 'SIN SEGURO' ? 'No está asegurado.' : $seguro['texto'] }}</p>
    @endforelse

    <h2>Padre / Madre / Tutor y contacto de emergencia</h2>
    @if ($jugador->tutores->isEmpty())
        <p style="color:#616e7c">Sin tutores cargados.</p>
    @else
        <table>
            <thead><tr><th>Relación</th><th>Nombre</th><th>DNI</th><th>Celular</th><th>Email</th></tr></thead>
            <tbody>
            @foreach ($jugador->tutores as $t)
                <tr><td>{{ $t->pivot->relacion }}</td><td>{{ $t->nombre_completo }}</td><td>{{ $t->dni ?: '—' }}</td><td>{{ $t->telefono ?: '—' }}</td><td>{{ $t->email ?: '—' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Observaciones (salud, alergias, autorizaciones)</h2>
    <div class="obs">{{ $jugador->detalles }}</div>

    <div class="firmas">
        <div>Firma del padre, madre o tutor</div>
        <div>Aclaración y DNI</div>
        <div>Firma y sello del club</div>
    </div>

    <div class="pie">{{ \App\Support\Marca::SISTEMA }} · HB Tecnología</div>
</div>
</body>
</html>
