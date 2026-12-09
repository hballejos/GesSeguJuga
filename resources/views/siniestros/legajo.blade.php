<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Legajo siniestro – {{ $s->jugador->nombre_completo }}</title>
    <style>
        body{font:13px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2933;max-width:860px;margin:0 auto;padding:24px}
        h1{font-size:20px;margin:0} h2{font-size:15px;border-bottom:2px solid #1f2933;padding-bottom:4px;margin:22px 0 10px}
        table{width:100%;border-collapse:collapse} td,th{border:1px solid #c9d1da;padding:5px 7px;text-align:left;vertical-align:top}
        th{background:#f1f4f7} .num{text-align:right;white-space:nowrap} .suave{color:#616e7c}
        .pre{white-space:pre-wrap} .img{margin:8px 0;page-break-inside:avoid} .img img{max-width:100%;max-height:900px;border:1px solid #ddd}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px 16px} .grid b{display:block;font-size:11px;color:#616e7c}
        .btn{display:inline-block;padding:8px 14px;border-radius:6px;background:#1f5fbf;color:#fff;border:0;font:inherit;cursor:pointer}
        @media print{.btn{display:none} body{padding:0} .salto{page-break-before:always}}
    </style>
</head>
<body>
@if (empty($paraZip))
    <p><button class="btn" onclick="window.print()">Imprimir / guardar como PDF</button></p>
@endif

<div style="display:flex;align-items:center;gap:12px">
    @if (empty($paraZip) && ($logoClub = \App\Support\Marca::logoClub()))<img src="{{ $logoClub }}" alt="" style="width:60px;height:60px;object-fit:contain">@endif
    <h1>{{ \App\Support\Marca::nombreClub() }} – Legajo de siniestro deportivo</h1>
</div>
<div class="suave">Generado el {{ now()->format('d/m/Y H:i') }}</div>

<h2>Jugador</h2>
<div class="grid">
    <div><b>Apellido y nombre</b>{{ $s->jugador->apellido }}, {{ $s->jugador->nombre }}</div>
    <div><b>DNI</b>{{ $s->jugador->dni }}</div>
    <div><b>Fecha de nacimiento</b>{{ fecha($s->jugador->fecha_nacimiento) ?: '—' }}</div>
    <div><b>Domicilio</b>{{ $s->jugador->direccion }} {{ $s->jugador->localidad }}</div>
    <div><b>Tutor</b>@foreach ($s->jugador->tutores as $t){{ $t->pivot->relacion }}: {{ $t->nombre_completo }} {{ $t->telefono }}@if (! $loop->last)<br>@endif @endforeach</div>
</div>

<h2>Siniestro</h2>
<div class="grid">
    <div><b>Fecha</b>{{ fecha($s->fecha) }}</div>
    <div><b>Lugar</b>{{ $s->lugar ?: '—' }}</div>
    <div><b>Estado</b>{{ $s->estadoNombre() }}</div>
    <div><b>Aseguradora</b>{{ $s->aseguradora?->nombre ?? '—' }}</div>
    <div><b>N° de siniestro</b>{{ $s->numero_siniestro ?: '—' }}</div>
    <div><b>Fecha de denuncia</b>{{ fecha($s->fecha_denuncia) ?: '—' }}</div>
</div>
<p class="pre">{{ $s->detalle }}</p>

<h2>Historial de atenciones</h2>
@forelse ($s->atenciones as $n => $at)
    <p><b>{{ $n + 1 }}. {{ fecha($at->fecha) }} {{ $at->horaTexto() }} – {{ $at->tipo }}</b>
        @if ($at->atendidoPor()) – Atendió: {{ $at->atendidoPor() }} @endif
        @if ($at->profesional?->matricula) (Mat. {{ $at->profesional->matricula }}) @endif<br>
        <span class="pre">{{ $at->detalle }}</span>
        @if ($at->adjuntos->count())<br><span class="suave">Adjuntos: {{ $at->adjuntos->pluck('nombre_original')->implode(', ') }}</span>@endif
    </p>
@empty
    <p class="suave">Sin atenciones.</p>
@endforelse

<h2>Gastos para reintegro</h2>
<table>
    <thead><tr><th>#</th><th>Fecha</th><th>Concepto</th><th>Proveedor</th><th>Comprobante</th><th class="num">Monto</th></tr></thead>
    <tbody>
    @forelse ($s->gastos as $n => $g)
        <tr><td>{{ $n + 1 }}</td><td>{{ fecha($g->fecha) }}</td><td>{{ $g->concepto }}</td><td>{{ $g->proveedor }}</td><td>{{ $g->comprobante_numero }}</td><td class="num">{{ pesos($g->monto) }}</td></tr>
    @empty
        <tr><td colspan="6" class="suave">Sin gastos.</td></tr>
    @endforelse
    </tbody>
    <tfoot>
        <tr><th colspan="5">TOTAL GASTADO</th><th class="num">{{ pesos($totalGastos) }}</th></tr>
        <tr><th colspan="5">Reintegrado</th><th class="num">{{ pesos($s->monto_reintegrado) }}</th></tr>
        <tr><th colspan="5">Pendiente de reintegro</th><th class="num">{{ pesos(max(0, $totalGastos - (float) $s->monto_reintegrado)) }}</th></tr>
    </tfoot>
</table>

@if (empty($paraZip))
    @php($todos = $s->adjuntos->concat($s->atenciones->flatMap->adjuntos)->concat($s->gastos->flatMap->adjuntos))
    @if ($todos->count())
        <h2 class="salto">Documentación adjunta</h2>
        @foreach ($todos as $a)
            <div class="img">
                <b>{{ $a->tipo_documento ?: 'Archivo' }}:</b> {{ $a->nombre_original }}
                @if ($a->esImagen())
                    <br><img src="{{ route('adjuntos.ver', $a) }}" alt="{{ $a->nombre_original }}">
                @else
                    – <a href="{{ route('adjuntos.ver', $a) }}" target="_blank">abrir</a> <span class="suave">(los PDF se imprimen aparte)</span>
                @endif
            </div>
        @endforeach
    @endif
@else
    <p class="suave">Los archivos están en las carpetas de este ZIP: 01_Siniestro, 02_Atenciones y 03_Comprobantes.</p>
@endif
</body>
</html>
