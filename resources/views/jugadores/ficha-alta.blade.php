@extends('layouts.hoja')
@section('titulo', 'Ficha de alta')
@section('encabezado', 'Ficha de alta')

@push('estilos')
    .linea{border-bottom:1px solid #9aa5b1;min-height:20px;padding-top:6px}
    h2{margin:10px 0 2px;font-size:12px}
    .cab{margin-bottom:8px;padding-bottom:8px}
    .firmas{margin-top:18px}
    .pie{margin-top:6px}
    @media print{.hoja{border-top-width:4px}}
    .campos{display:grid;gap:4px 16px;margin-bottom:4px}
    .c2{grid-template-columns:1fr 1fr} .c3{grid-template-columns:1fr 1fr 1fr} .c4{grid-template-columns:2fr 1fr 1fr 1fr}
    .campos label{display:block;font-size:10px;color:#616e7c;text-transform:uppercase;letter-spacing:.03em;margin-top:4px}
    .opciones{display:flex;flex-wrap:wrap;gap:4px 18px;padding-top:6px}
    .caja{display:inline-block;width:12px;height:12px;border:1px solid #52606d;border-radius:2px;vertical-align:-2px;margin-right:5px}
    .act{break-inside:avoid;margin-bottom:6px}
    .act b{display:block;margin-bottom:2px}
    .actividades{columns:2;column-gap:24px}
    .legal{font-size:10px;line-height:1.35;color:#3e4c59;text-align:justify;margin:3px 0}
    .uso{border:1px dashed #9aa5b1;border-radius:6px;padding:4px 10px 8px;margin-top:12px}
@endpush

@section('contenido')
    <h2>Datos del jugador/a</h2>
    <div class="campos c2">
        <div><label>Apellido</label><div class="linea"></div></div>
        <div><label>Nombre</label><div class="linea"></div></div>
    </div>
    <div class="campos c4">
        <div><label>DNI</label><div class="linea"></div></div>
        <div><label>Fecha de nacimiento</label><div class="linea">&nbsp;&nbsp;&nbsp;&nbsp;/&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/</div></div>
        <div><label>Sexo</label><div class="opciones"><span><span class="caja"></span>F</span><span><span class="caja"></span>M</span><span><span class="caja"></span>X</span></div></div>
        <div><label>Celular</label><div class="linea"></div></div>
    </div>
    <div class="campos c4">
        <div><label>Domicilio</label><div class="linea"></div></div>
        <div><label>Localidad</label><div class="linea"></div></div>
        <div style="grid-column:span 2"><label>Email</label><div class="linea"></div></div>
    </div>

    <h2>Actividad</h2>
    @if ($actividades->isEmpty())
        <div class="linea"></div>
    @else
        <div class="actividades">
            @foreach ($actividades as $a)
                <div class="act">
                    <b><span class="caja"></span>{{ $a->nombre }}</b>
                    @if ($a->categorias->isNotEmpty())
                        <div class="opciones" style="padding:0 0 0 18px">
                            @foreach ($a->categorias as $c)<span><span class="caja"></span>{{ $c->nombre }}</span>@endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @foreach ([1, 2] as $n)
        <h2>{{ $n === 1 ? 'Padre / Madre / Tutor (responsable)' : 'Otro padre / madre / tutor (opcional)' }}</h2>
        <div class="campos">
            <div class="opciones">
                @foreach (\App\Models\Tutor::RELACIONES as $rel)<span><span class="caja"></span>{{ $rel }}</span>@endforeach
                <span style="margin-left:auto"><span class="caja"></span>Recibe los recibos y avisos por WhatsApp</span>
            </div>
        </div>
        <div class="campos c4">
            <div><label>Apellido y nombre</label><div class="linea"></div></div>
            <div><label>DNI</label><div class="linea"></div></div>
            <div><label>Celular (WhatsApp)</label><div class="linea"></div></div>
            <div><label>Email</label><div class="linea"></div></div>
        </div>
    @endforeach

    <h2>Salud y observaciones</h2>
    <div class="campos c3">
        <div><label>Obra social / prepaga y N°</label><div class="linea"></div></div>
        <div><label>Grupo sanguíneo</label><div class="linea"></div></div>
        <div><label>Contacto de emergencia (nombre y tel.)</label><div class="linea"></div></div>
    </div>
    <div class="campos"><div><label>Alergias, medicación, enfermedades o lesiones a tener en cuenta</label><div class="linea"></div></div></div>

    <h2>Autorizaciones</h2>
    <p class="legal"><span class="caja"></span>Declaro que el/la jugador/a se encuentra en condiciones físicas para realizar la actividad y me comprometo a presentar el apto médico cuando el club lo solicite.</p>
    <p class="legal"><span class="caja"></span>Autorizo al club a tomar y publicar fotos y videos del/la jugador/a en actividades deportivas, en sus medios y redes oficiales.</p>
    <p class="legal"><span class="caja"></span>Presto conformidad para que {{ \App\Support\Marca::nombreClub() }} registre estos datos para la gestión deportiva, de cuotas y del seguro
        (incluida su comunicación a la compañía aseguradora). Podré acceder a ellos, rectificarlos o pedir su supresión en cualquier momento (Ley 25.326 de Protección de Datos Personales).</p>

    <div class="firmas">
        <div>Firma del padre/madre/tutor</div>
        <div>Aclaración y DNI</div>
        <div>Fecha</div>
    </div>

    <div class="uso">
        <b style="font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#616e7c">Para uso del club</b>
        <div class="campos c4" style="margin-top:0">
            <div><label>Recibido por</label><div class="linea"></div></div>
            <div><label>Fecha de alta</label><div class="linea"></div></div>
            <div><label>Cargado en el sistema</label><div class="opciones"><span><span class="caja"></span>Sí</span></div></div>
            <div><label>Alta en el seguro</label><div class="linea"></div></div>
        </div>
    </div>
@endsection
