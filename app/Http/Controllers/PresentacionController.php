<?php

namespace App\Http\Controllers;

use App\Models\Siniestro;
use App\Services\PresentacionSiniestro;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Documentación para presentar un siniestro a la aseguradora (denuncia, solicitud de pago, liquidación, .zip). */
class PresentacionController extends Controller
{
    public function index(Siniestro $siniestro)
    {
        $p = new PresentacionSiniestro($siniestro);

        return view('siniestros.presentacion', [
            's' => $siniestro,
            'formato' => $p->formato(),
            'aseguradora' => $p->aseguradora(),
            'controles' => $p->controles(),
            'datos' => $p->datos(),
        ]);
    }

    public function descargar(Siniestro $siniestro, string $documento)
    {
        $p = new PresentacionSiniestro($siniestro);
        if (! $p->aseguradora()) {
            return redirect()->route('siniestros.presentacion', $siniestro)->with('error', 'Primero vinculá el siniestro con una aseguradora.');
        }
        $soloSancor = ['denuncia', 'nota-pdf', 'nota-word'];
        abort_if(in_array($documento, $soloSancor, true) && $p->formato() !== 'sancor', 404);

        $tmp = tempnam(sys_get_temp_dir(), 'pres');
        try {
            switch ($documento) {
                case 'denuncia':
                    $p->denunciaSancor($tmp);
                    [$nombre, $tipo] = [$p->nombreArchivo('Denuncia.pdf'), 'application/pdf'];
                    break;
                case 'nota-pdf':
                    $p->notaSancorPdf($tmp);
                    [$nombre, $tipo] = [$p->nombreArchivo('Solicitud de pago.pdf'), 'application/pdf'];
                    break;
                case 'nota-word':
                    $p->notaSancorDocx($tmp);
                    [$nombre, $tipo] = [$p->nombreArchivo('Solicitud de pago.docx'), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    break;
                case 'liquidacion':
                    $p->liquidacion($tmp);
                    [$nombre, $tipo] = [$p->nombreArchivo('Liquidacion de gastos.pdf'), 'application/pdf'];
                    break;
                case 'zip':
                    @unlink($tmp);
                    $tmp = $p->zip();
                    [$nombre, $tipo] = [$p->nombreArchivo('Presentacion.zip'), 'application/zip'];
                    break;
                default:
                    abort(404);
            }
        } catch (\Throwable $e) {
            @unlink($tmp);
            report($e);

            return back()->with('error', 'No se pudo armar el documento: '.$e->getMessage());
        }

        \App\Support\Auditor::registrar('descarga', 'Siniestros', 'Descargó "'.$nombre.'" del siniestro #'.$siniestro->id.' de '.($siniestro->jugador?->nombre_completo ?? ''), $siniestro);

        return response()->download($tmp, $nombre, ['Content-Type' => $tipo])->deleteFileAfterSend();
    }

    /** Después de mandar todo: estado "Reintegro solicitado" y fecha de denuncia si no estaba. */
    public function marcarPresentado(Request $request, Siniestro $siniestro)
    {
        $d = $request->validate(['estado' => ['required', Rule::in(['denunciado', 'reintegro_solicitado'])]]);
        $siniestro->update([
            'estado' => $d['estado'],
            'fecha_denuncia' => $siniestro->fecha_denuncia ?? now()->toDateString(),
        ]);

        return redirect()->route('siniestros.show', $siniestro)->with('ok', 'Siniestro marcado como "'.$siniestro->estadoNombre().'".');
    }
}
