<?php

namespace App\Services;

use App\Models\Adjunto;
use App\Models\Aseguradora;
use App\Models\Cobertura;
use App\Models\Siniestro;
use App\Models\Tutor;
use App\Support\CertificadosCbu;
use App\Support\Docx;
use App\Support\Marca;
use App\Support\Pdf\EscribirSobrePdf;
use App\Support\Pdf\PdfSimple;
use App\Support\Siniestros\SancorCampos;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Documentación para presentar un siniestro a la aseguradora:
 *  - SANCOR: denuncia (su PDF oficial completado) + solicitud de pago (Word y PDF)
 *  - Todas: liquidación de gastos (reintegrables y no), copia del DNI, comprobante de CBU,
 *    comprobantes de los gastos reintegrables y estudios/recetas, todo en un .zip.
 */
class PresentacionSiniestro
{
    private const MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public function __construct(private Siniestro $s)
    {
        $s->loadMissing(['jugador.tutores', 'jugador.adjuntos', 'jugador.coberturas.poliza.aseguradora', 'aseguradora',
            'adjuntos', 'atenciones.adjuntos', 'atenciones.profesional', 'gastos.adjuntos']);
    }

    /** La aseguradora es la del siniestro (requisito previo: sin ella no se arma la presentación). */
    public function aseguradora(): ?Aseguradora
    {
        return $this->s->aseguradora;
    }

    public function formato(): ?string
    {
        return $this->aseguradora()?->formato;
    }

    // ---------- Datos ----------

    /** Datos comunes a todos los formularios. */
    public function datos(): array
    {
        $j = $this->s->jugador;
        $cob = $this->cobertura();
        $menor = $j->fecha_nacimiento && $j->fecha_nacimiento->diffInYears($this->s->fecha) < 18;
        $tutor = $menor ? $this->tutor() : null;
        $atencion = $this->s->atenciones->first();

        return [
            'club_razon' => cfg('razon_social_club') ?: Marca::nombreClub(),
            'club_cuit' => preg_replace('/\D/', '', (string) cfg('cuit_club')),
            'club_calle' => cfg('club_calle') ?: cfg('direccion_club'),
            'club_numero' => cfg('club_numero'),
            'club_piso' => cfg('club_piso'),
            'club_dto' => cfg('club_dto'),
            'club_cp' => cfg('club_cp'),
            'club_localidad' => cfg('club_localidad'),
            'club_provincia' => cfg('club_provincia'),
            'club_telefono' => cfg('telefono_club'),
            'cbu' => preg_replace('/\D/', '', (string) cfg('banco_cbu')), // de Datos del club
            'banco' => cfg('banco_nombre'),
            'titular' => cfg('banco_titular') ?: (cfg('razon_social_club') ?: Marca::nombreClub()),
            'titular_cuit' => cfg('banco_cuit') ?: cfg('cuit_club'),
            'jugador' => $j->apellido.' '.$j->nombre,
            'jugador_dni' => preg_replace('/\D/', '', (string) $j->dni),
            'jugador_calle' => $j->direccion,
            'jugador_cp' => $j->codigo_postal ?: cfg('club_cp'),
            'jugador_localidad' => $j->localidad ?: cfg('club_localidad'),
            'jugador_provincia' => $j->provincia ?: cfg('club_provincia'),
            'jugador_telefono' => $j->telefono ?: $j->contactoCobro()?->telefono,
            'jugador_email' => $j->email ?: $j->contactoCobro()?->email,
            'menor' => $menor,
            'tutor' => $tutor ? trim($tutor->apellido.' '.$tutor->nombre) : null,
            'tutor_dni' => $tutor ? preg_replace('/\D/', '', (string) $tutor->dni) : null,
            'tutor_email' => $tutor?->email,
            'tutor_relacion' => $tutor?->pivot?->relacion,
            'poliza' => $cob?->poliza?->numero ?? $cob?->numero,
            'poliza_nombre' => $cob?->nombrePoliza(),
            'siniestro' => $this->s->numero_siniestro,
            'fecha' => $this->s->fecha,
            'hora' => $this->s->horaTexto(),
            'lugar' => $this->s->lugar,
            'descripcion' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->s->detalle))),
            'prestador' => $atencion ? ($atencion->profesional?->nombre_completo ?: $atencion->prestador) : null,
            'testigos' => $this->s->listaTestigos(),
            'acta' => $this->s->acta_policial,
            'previos' => $this->s->accidentes_previos,
            'reintegrable' => round((float) $this->s->gastos->where('reintegrable', true)->sum('monto'), 2),
            'no_reintegrable' => round((float) $this->s->gastos->where('reintegrable', false)->sum('monto'), 2),
        ];
    }

    /**
     * Lo que falta o conviene revisar antes de mandar.
     *
     * @return array<int, array{nivel:string, texto:string}> nivel: falta | aviso | ok
     */
    public function controles(): array
    {
        $d = $this->datos();
        $c = [];
        $agregar = function (bool $bien, string $texto, string $nivel = 'falta') use (&$c) {
            $c[] = ['nivel' => $bien ? 'ok' : $nivel, 'texto' => $texto];
        };
        $aseg = $this->aseguradora();
        $agregar((bool) $aseg, $aseg ? 'Aseguradora: '.$aseg->nombre : 'El siniestro no está vinculado a una aseguradora (elegila en Editar datos del siniestro)');
        if ($aseg) {
            $agregar((bool) $this->formato(), 'Formularios propios de '.$aseg->nombre.' (en Aseguradoras → Formularios)', 'aviso');
        }
        $sinTipo = $this->s->gastos->filter(fn ($g) => ! $g->tipo);
        if ($sinTipo->isNotEmpty()) {
            $agregar(false, 'Gastos sin tipo (revisá que los traslados estén como no reintegrables): '.$sinTipo->map(fn ($g) => $g->concepto)->implode(', '), 'aviso');
        }
        $agregar((bool) $d['poliza'], 'N° de póliza (el jugador tiene que estar asegurado en una póliza con número a la fecha del siniestro)');
        $agregar((bool) $d['siniestro'], 'N° de siniestro (lo da la aseguradora; hace falta para la solicitud de pago)', 'aviso');
        $agregar((bool) $d['hora'], 'Hora del siniestro', 'aviso');
        $agregar($d['descripcion'] !== '', 'Descripción del hecho (detalle del siniestro)');
        $agregar((bool) $d['jugador_calle'] && (bool) $d['jugador_localidad'], 'Domicilio del jugador', 'aviso');
        if ($d['menor']) {
            $agregar((bool) $d['tutor'] && (bool) $d['tutor_dni'], 'Padre/madre/tutor con DNI (firma por ser menor)');
        }
        $agregar((bool) $this->adjuntosJugador('DNI')->count(), 'Copia del DNI del jugador (en sus Documentos, tipo "DNI")');
        $agregar(strlen($d['club_cuit']) === 11 && (bool) $d['club_calle'] && (bool) $d['club_localidad'], 'Datos del club: razón social, CUIT, dirección (Datos del club → Datos para la aseguradora)');
        $agregar(strlen($d['cbu']) === 22, 'CBU del club para el reintegro');
        $agregar(CertificadosCbu::lista() !== [], 'Certificado de CBU firmado por el tesorero (Datos del club)');
        $agregar($d['reintegrable'] > 0, 'Gastos reintegrables cargados');
        $sinComprobante = $this->s->gastos->where('reintegrable', true)->filter(fn ($g) => $g->adjuntos->isEmpty());
        $agregar($sinComprobante->isEmpty(), $sinComprobante->isEmpty() ? 'Comprobantes de todos los gastos reintegrables'
            : 'Comprobante de: '.$sinComprobante->map(fn ($g) => $g->concepto.' ('.pesos($g->monto).')')->implode(', '));

        return $c;
    }

    // ---------- Documentos ----------

    /** Denuncia de SANCOR sobre su formulario oficial. */
    public function denunciaSancor(string $destino): void
    {
        $d = $this->datos();
        $pdf = new EscribirSobrePdf(resource_path('plantillas/sancor/denuncia.pdf'));
        $campo = function (string $nombre, ?string $texto, bool $multi = false, float $tam = 9) use ($pdf) {
            [$pag, $r, $casilleros] = SancorCampos::DENUNCIA[$nombre];
            $casilleros ? $pdf->casilleros($pag, $r, $texto, $casilleros) : $pdf->enRecuadro($pag, $r, $texto, $tam, $multi);
        };
        $marca = function (string $nombre) use ($pdf) {
            [$pag, $r] = SancorCampos::DENUNCIA[$nombre];
            $pdf->marcar($pag, $r);
        };

        $campo('poliza', $d['poliza']);
        $campo('nro_siniestro', $d['siniestro']);
        // Tomador: el club
        $campo('tom_nombre', $d['club_razon'], false, 10);
        if (strlen($d['club_cuit']) === 11) {
            $marca('tom_cuit');
            $campo('tom_doc1', substr($d['club_cuit'], 0, 2));
            $campo('tom_doc2', substr($d['club_cuit'], 2, 8));
            [$pag, $r] = SancorCampos::DENUNCIA['tom_doc3'];
            $pdf->casilleros($pag, $r, substr($d['club_cuit'], 10, 1), 1);
        }
        $campo('tom_calle', $d['club_calle'], false, 10);
        $campo('tom_numero', $d['club_numero'], false, 10);
        $campo('tom_piso', $d['club_piso'], false, 10);
        $campo('tom_dto', $d['club_dto'], false, 10);
        $campo('tom_cp', $d['club_cp'], false, 10);
        $campo('tom_localidad', $d['club_localidad'], false, 10);
        $campo('tom_provincia', $d['club_provincia'], false, 10);
        $campo('tom_telefono', $d['club_telefono'], false, 10);
        // Asegurado: el jugador
        $campo('ase_nombre', $d['jugador'], false, 10);
        if ($d['jugador_dni'] !== '') {
            $marca('ase_dni');
            $campo('ase_doc2', $d['jugador_dni']);
        }
        $campo('ase_calle', $d['jugador_calle'], false, 10);
        $campo('ase_cp', $d['jugador_cp'], false, 10);
        $campo('ase_localidad', $d['jugador_localidad'], false, 10);
        $campo('ase_provincia', $d['jugador_provincia'], false, 10);
        $campo('ase_telefono', $d['jugador_telefono'], false, 10);
        // Accidente
        $campo('acc_fecha', $d['fecha']->format('d/m/Y'), false, 10);
        $campo('acc_hora', $d['hora'], false, 10);
        $campo('acc_lugar', $d['lugar'], false, 10);
        $campo('acc_cp', $d['club_cp'], false, 10);
        $campo('acc_localidad', $d['club_localidad'], false, 10);
        $campo('acc_provincia', $d['club_provincia'], false, 10);
        $campo('acc_descripcion', $d['descripcion'], true, 10);
        $campo('acc_prestador', $d['prestador'], false, 10);
        foreach (array_slice($d['testigos'], 0, 3) as $i => $t) {
            $campo('testigo'.($i + 1), $t['nombre']);
            $campo('testigo'.($i + 1).'_dom', $t['domicilio']);
        }
        if ($d['acta'] !== null) {
            $marca($d['acta'] ? 'acta_si' : 'acta_no');
        }
        $campo('previos', $d['previos'] ?: 'No');
        // Lugar y fecha de la denuncia; aclaración de quien firma
        $campo('firma_lugar', $d['club_localidad']);
        $campo('firma_dia', now()->format('d'));
        $campo('firma_mes', now()->format('m'));
        $campo('firma_anio', now()->format('Y'));
        $campo('aclaracion_accidentado', $d['menor'] && $d['tutor'] ? $d['tutor'].' (por '.$d['jugador'].')' : $d['jugador'], false, 7.5);

        $pdf->guardar($destino);
    }

    /** Valores para la nota de solicitud de pago (Word y PDF). */
    private function valoresNota(): array
    {
        $d = $this->datos();
        $hoy = now();
        $firmante = $d['menor'] && $d['tutor'] ? $d['tutor'] : $d['jugador'];
        $dniFirmante = $d['menor'] && $d['tutor'] ? $d['tutor_dni'] : $d['jugador_dni'];

        return [
            'LUGAR_FECHA' => ($d['club_localidad'] ? $d['club_localidad'].' ' : '').$hoy->format('d').' de '.self::MESES[(int) $hoy->format('n')].' de '.$hoy->format('Y').'.',
            'NOMBRE' => mb_strtoupper($firmante),
            'DNI' => self::dniConPuntos($dniFirmante),
            'CARACTER' => $d['menor'] && $d['tutor']
                ? 'en representación de mi hijo/a menor de edad '.mb_strtoupper($d['jugador']).', DNI N° '.self::dniConPuntos($d['jugador_dni']).', en su carácter de Asegurado'
                : 'por derecho propio en mi carácter de Asegurado',
            'POLIZA' => $d['poliza'] ?: '______________________',
            'CERTIFICADO' => '______________________',
            'MONTO_LETRAS' => mb_strtoupper(numero_a_letras($d['reintegrable'])),
            'MONTO' => number_format($d['reintegrable'], 2, ',', '.'),
            'SINIESTRO' => $d['siniestro'] ?: '__________________',
            'CBU' => $d['cbu'] ?: '______________________',
            'TITULAR' => $d['titular'].($d['titular_cuit'] ? ' CUIT '.self::cuitConGuiones($d['titular_cuit']) : ''),
            'ACLARACION' => $firmante,
            'DOCUMENTO' => 'DNI '.self::dniConPuntos($dniFirmante),
            'EMAIL' => ($d['menor'] && $d['tutor'] ? $d['tutor_email'] : null) ?: $d['jugador_email'] ?: '..........................................',
        ];
    }

    public function notaSancorDocx(string $destino): void
    {
        Docx::completar(resource_path('plantillas/sancor/solicitud_pago.docx'), $destino, $this->valoresNota());
    }

    public function notaSancorPdf(string $destino): void
    {
        $v = $this->valoresNota();
        $p = new PdfSimple(70, 70);
        $p->linea('SOLICITUD DE PAGO', 13, true, 'centro', true)->espacio(18)
            ->linea($v['LUGAR_FECHA'], 11, false, 'derecha')->espacio(18)
            ->linea('SANCOR COOPERATIVA DE SEGUROS LTDA.', 11)
            ->linea('Av. Independencia 333 – Sunchales – Santa Fe', 11)
            ->linea('S                /                D', 11, false, 'izquierda', true)->espacio(16)
            ->parrafo([
                ['Quien suscribe, ', false], [$v['NOMBRE'], true], [', DNI N° ', false], [$v['DNI'], true],
                [', '.$v['CARACTER'].' en la Póliza de Seguro de Personas, Referencia N° '.$v['POLIZA'].', Certificado N° '.$v['CERTIFICADO']
                    .', por medio del presente vengo de manera voluntaria a solicitar que la suma de pesos '.$v['MONTO_LETRAS'].' ($ '.$v['MONTO']
                    .'.-) debida por vuestra Aseguradora en concepto de reintegro de gastos efectuados en el marco de la cobertura Asistencia Médica Farmacéutica, siniestro N° ', false],
                [$v['SINIESTRO'], true], [', sea liquidada mediante transferencia bancaria a la ', false], ['CBU N° '.$v['CBU'], true],
                [', cuyo/a titular es el/la Sr./Sra. ', false], [$v['TITULAR'], true], ['.', false],
            ], 10.5, true, 1.6)->espacio(8)
            ->parrafo('Efectuado dicho pago, dentro de los diez (10) días hábiles siguientes a la recepción del presente, se entenderá el cumplimiento pleno y total, por parte de Sancor Cooperativa de Seguros Ltda., de las obligaciones nacidas del mencionado contrato de seguros hasta la fecha, sin existir obligaciones patrimoniales ni extrapatrimoniales de cumplimiento pendiente.', 10.5, true, 1.6)
            ->espacio(26)
            ->linea('Firma en conformidad:', 10.5)->espacio(22)
            ->linea('Firma: ..................................................................', 10.5)->espacio(8)
            ->linea('Aclaración: '.$v['ACLARACION'], 10.5)->espacio(8)
            ->linea('Tipo y Nº de documento: '.$v['DOCUMENTO'], 10.5)->espacio(8)
            ->linea('CUIT/CUIL/CDI: ..................................................', 10.5)->espacio(8)
            ->linea('E-Mail: '.$v['EMAIL'], 10.5);
        $p->guardar($destino, 'Solicitud de pago');
    }

    /** Liquidación de gastos: reintegrables (lo que se pide) y no reintegrables (no se piden). */
    public function liquidacion(string $destino): void
    {
        $d = $this->datos();
        $p = new PdfSimple(50, 50);
        $p->linea(Marca::nombreClub(), 13, true)
            ->linea('Liquidación de gastos – Siniestro'.($d['siniestro'] ? ' N° '.$d['siniestro'] : ''), 12, true)->espacio(4)
            ->linea('Asegurado: '.$d['jugador'].' – DNI '.self::dniConPuntos($d['jugador_dni']), 10)
            ->linea('Fecha del siniestro: '.$d['fecha']->format('d/m/Y').' · Aseguradora: '.($this->aseguradora()?->nombre ?? '—')
                .($d['poliza'] ? ' · Póliza N° '.$d['poliza'] : ''), 10)->espacio(10);

        $tabla = function (string $titulo, $gastos, bool $reintegrable) use ($p) {
            $p->linea($titulo, 11, true)->espacio(2);
            $filas = [];
            foreach ($gastos as $i => $g) {
                $filas[] = [(string) ($i + 1), $g->fecha->format('d/m/Y'), $g->tipo ?? '', $g->concepto, (string) $g->proveedor, (string) $g->comprobante_numero,
                    $reintegrable ? ($g->adjuntos->isNotEmpty() ? 'Sí' : 'FALTA') : '', pesos($g->monto)];
            }
            $total = (float) $gastos->sum('monto');
            $filas[] = ['', '', '', 'Total', '', '', '', pesos($total)];
            $p->tabla(['N°', 'Fecha', 'Tipo', 'Concepto', 'Proveedor', 'Factura N°', 'Compr.', 'Importe'], $filas,
                [3, 9.5, 12, 18, 13, 9, 6.5, 10.5], [0 => 'centro', 7 => 'derecha', 6 => 'centro'], [count($filas) - 1], 8);
        };
        $reint = $this->s->gastos->where('reintegrable', true)->values();
        $noReint = $this->s->gastos->where('reintegrable', false)->values();
        $tabla('Gastos que se solicitan (reintegrables)', $reint, true);
        if ($noReint->isNotEmpty()) {
            $p->espacio(6);
            $tabla('Gastos NO reintegrables (no se incluyen en la solicitud)', $noReint, false);
        }
        $p->espacio(6)
            ->parrafo([['Monto solicitado: '.pesos($d['reintegrable']).' (pesos '.numero_a_letras($d['reintegrable']).')', true]], 10.5, false, 1.3);
        if ($d['cbu']) {
            $p->parrafo('Transferir a CBU '.$d['cbu'].($d['banco'] ? ' ('.$d['banco'].')' : '').' – Titular: '.$d['titular']
                .($d['titular_cuit'] ? ' – CUIT '.self::cuitConGuiones($d['titular_cuit']) : ''), 9.5, false, 1.3);
        }
        $p->pie(Marca::nombreClub().' · Generado el '.now()->format('d/m/Y H:i').' · '.Marca::SISTEMA);
        $p->guardar($destino, 'Liquidacion de gastos');
    }

    /** Arma todo en un .zip y devuelve la ruta (temporal). */
    public function zip(): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('El servidor no tiene la extensión ZIP de PHP.');
        }
        $tmp = storage_path('app/private/respaldos/tmp_presentacion_'.$this->s->id.'_'.Str::random(6));
        @mkdir($tmp, 0700, true);
        $zipRuta = $tmp.'.zip';
        $zip = new ZipArchive;
        $zip->open($zipRuta, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        try {
            if ($this->formato() === 'sancor') {
                $this->denunciaSancor($tmp.'/denuncia.pdf');
                $zip->addFile($tmp.'/denuncia.pdf', '01 Denuncia de siniestro.pdf');
                $this->notaSancorPdf($tmp.'/nota.pdf');
                $zip->addFile($tmp.'/nota.pdf', '02 Solicitud de pago.pdf');
                $this->notaSancorDocx($tmp.'/nota.docx');
                $zip->addFile($tmp.'/nota.docx', '02 Solicitud de pago (para editar).docx');
            }
            $this->liquidacion($tmp.'/liquidacion.pdf');
            $zip->addFile($tmp.'/liquidacion.pdf', '03 Liquidacion de gastos.pdf');

            $disco = Storage::disk('local');
            $poner = function (Adjunto $a, string $nombre) use ($zip, $disco) {
                if ($disco->exists($a->ruta)) {
                    $ext = strtolower(pathinfo($a->nombre_original, PATHINFO_EXTENSION) ?: pathinfo($a->ruta, PATHINFO_EXTENSION));
                    $zip->addFile($disco->path($a->ruta), $nombre.($ext ? '.'.$ext : ''));
                }
            };
            foreach ($this->adjuntosJugador('DNI')->values() as $i => $a) {
                $poner($a, '04 DNI del asegurado'.($i ? ' '.($i + 1) : ''));
            }
            foreach (CertificadosCbu::lista() as $i => $c) {
                $zip->addFile($disco->path($c['ruta']), '05 Certificado de CBU'.($i ? ' ('.($i + 1).')' : '').'.'.pathinfo($c['ruta'], PATHINFO_EXTENSION));
            }
            foreach ($this->s->gastos->where('reintegrable', true)->values() as $n => $g) {
                foreach ($g->adjuntos->values() as $i => $a) {
                    $poner($a, '06 Comprobantes de gastos/'.str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT).' '.$g->fecha->format('Y-m-d').' '
                        .Str::limit(Str::ascii($g->concepto), 40, '').' $'.number_format((float) $g->monto, 2, ',', '').($i ? ' ('.($i + 1).')' : ''));
                }
            }
            $k = 1;
            foreach ($this->s->adjuntos as $a) {
                $poner($a, '07 Documentacion medica y del hecho/'.str_pad((string) $k++, 2, '0', STR_PAD_LEFT).' '.Str::limit(Str::ascii($a->tipo_documento ?: pathinfo($a->nombre_original, PATHINFO_FILENAME)), 50, ''));
            }
            foreach ($this->s->atenciones as $at) {
                foreach ($at->adjuntos as $a) {
                    $poner($a, '07 Documentacion medica y del hecho/'.str_pad((string) $k++, 2, '0', STR_PAD_LEFT).' '.$at->fecha->format('Y-m-d').' '
                        .Str::limit(Str::ascii($at->tipo.' - '.($a->tipo_documento ?: pathinfo($a->nombre_original, PATHINFO_FILENAME))), 60, ''));
                }
            }
            $zip->close();
        } finally {
            foreach (glob($tmp.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tmp);
        }

        return $zipRuta;
    }

    public function nombreArchivo(string $sufijo): string
    {
        return 'Siniestro '.($this->s->numero_siniestro ?: $this->s->id).' - '.Str::ascii($this->s->jugador->apellido.' '.$this->s->jugador->nombre).' - '.$sufijo;
    }

    // ---------- Auxiliares ----------

    /** Cobertura vigente a la fecha del siniestro (preferentemente de la aseguradora del siniestro). */
    private function cobertura(): ?Cobertura
    {
        $fecha = $this->s->fecha;
        $vigentes = $this->s->jugador->coberturas->filter(fn ($c) => (! $c->alta || $c->alta->lte($fecha)) && (! $c->baja || $c->baja->gt($fecha)));
        $aseg = $this->s->aseguradora_id; // (sin llamar a aseguradora(): esta función la usa)

        return $vigentes->first(fn ($c) => $aseg && ($c->poliza?->aseguradora_id ?? $c->aseguradora_id) === $aseg)
            ?? $vigentes->first()
            ?? $this->s->jugador->coberturas->first();
    }

    /** Padre/madre/tutor que firma por un menor: el contacto principal, si es padre o madre. */
    private function tutor(): ?Tutor
    {
        $tutores = $this->s->jugador->tutores;

        return $tutores->firstWhere('pivot.contacto_cobro', true) ?? $tutores->first();
    }

    private function adjuntosJugador(string $tipo)
    {
        return $this->s->jugador->adjuntos->filter(fn ($a) => mb_strtolower((string) $a->tipo_documento) === mb_strtolower($tipo));
    }

    private static function dniConPuntos(?string $dni): string
    {
        $dni = preg_replace('/\D/', '', (string) $dni);

        return $dni === '' ? '______________' : number_format((int) $dni, 0, '', '.');
    }

    private static function cuitConGuiones(string $cuit): string
    {
        $c = preg_replace('/\D/', '', $cuit);

        return strlen($c) === 11 ? substr($c, 0, 2).'-'.substr($c, 2, 8).'-'.substr($c, 10) : $cuit;
    }
}
