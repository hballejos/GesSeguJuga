<?php

namespace App\Http\Controllers;

use App\Models\Aseguradora;
use App\Models\Atencion;
use App\Models\GastoSiniestro;
use App\Models\Jugador;
use App\Models\Profesional;
use App\Models\Siniestro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiniestroController extends Controller
{
    public function index(Request $request)
    {
        $estado = $request->query('estado', 'abiertos');

        $siniestros = Siniestro::with(['jugador', 'aseguradora'])
            ->withSum('gastos', 'monto')
            ->when($estado === 'abiertos', fn ($q) => $q->whereNotIn('estado', ['reintegrado', 'cerrado']))
            ->when($estado !== 'abiertos' && $estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('jugador', fn ($j) => $j->buscar($request->query('q'))))
            ->orderByDesc('fecha')->paginate(30)->withQueryString();

        return view('siniestros.index', compact('siniestros', 'estado'));
    }

    public function create(Request $request)
    {
        $jugador = $request->filled('jugador') ? Jugador::find($request->query('jugador')) : null;
        $cobertura = $jugador?->coberturaVigente();

        return view('siniestros.create', [
            'jugador' => $jugador,
            'cobertura' => $cobertura,
            'aseguradoras' => Aseguradora::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'jugador_id' => ['required', 'exists:jugadores,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'lugar' => ['nullable', 'string', 'max:160'],
            'detalle' => ['required', 'string', 'max:60000'],
            'fecha_denuncia' => ['nullable', 'date', 'after_or_equal:fecha'],
            'aseguradora_id' => ['nullable', 'exists:aseguradoras,id'],
            'numero_siniestro' => ['nullable', 'string', 'max:60'],
            'archivos' => ['nullable', 'array', 'max:20'],
            'archivos.*' => AdjuntoController::REGLAS_ARCHIVO,
        ]);
        $d['estado'] = ! empty($d['fecha_denuncia']) ? 'denunciado' : 'abierto';

        $siniestro = Siniestro::create(collect($d)->except('archivos')->all());
        AdjuntoController::guardarArchivos($request, $siniestro, $request->input('tipo_documento', 'Ficha del partido'));

        return redirect()->route('siniestros.show', $siniestro)->with('ok', 'Siniestro registrado.');
    }

    public function show(Siniestro $siniestro)
    {
        $siniestro->load(['jugador.tutores', 'aseguradora', 'adjuntos', 'atenciones.adjuntos', 'atenciones.gastos', 'atenciones.profesional', 'gastos.adjuntos', 'gastos.atencion']);

        return view('siniestros.show', [
            's' => $siniestro,
            'aseguradoras' => Aseguradora::orderBy('nombre')->get(),
            'profesionales' => Profesional::where('activo', true)->orWhereIn('id', $siniestro->atenciones->pluck('profesional_id')->filter()->all())->orderBy('especialidad')->orderBy('apellido')->get()->groupBy('especialidad'),
            'totalGastos' => (float) $siniestro->gastos->sum('monto'),
        ]);
    }

    public function update(Request $request, Siniestro $siniestro)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'lugar' => ['nullable', 'string', 'max:160'],
            'detalle' => ['required', 'string', 'max:60000'],
            'fecha_denuncia' => ['nullable', 'date', 'after_or_equal:fecha'],
            'aseguradora_id' => ['nullable', 'exists:aseguradoras,id'],
            'numero_siniestro' => ['nullable', 'string', 'max:60'],
            'estado' => ['required', Rule::in(array_keys(Siniestro::ESTADOS))],
            'monto_reintegrado' => ['nullable', 'numeric', 'min:0'],
        ]);
        $d['monto_reintegrado'] = $d['monto_reintegrado'] ?? 0;
        $siniestro->update($d);

        return back()->with('ok', 'Siniestro actualizado.');
    }

    public function destroy(Siniestro $siniestro)
    {
        foreach ($siniestro->adjuntos as $a) {
            $a->delete();
        }
        foreach ($siniestro->atenciones as $at) {
            $at->adjuntos->each->delete();
        }
        foreach ($siniestro->gastos as $g) {
            $g->adjuntos->each->delete();
        }
        $siniestro->delete();

        return redirect()->route('siniestros.index')->with('ok', 'Siniestro eliminado.');
    }

    // ---------- Atenciones (historial) ----------
    public function agregarAtencion(Request $request, Siniestro $siniestro)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date'],
            'hora' => ['nullable', 'date_format:H:i'],
            'tipo' => ['required', 'string', 'max:40'],
            'profesional_id' => ['nullable', 'exists:profesionales,id'],
            'prestador' => ['nullable', 'string', 'max:160'],
            'detalle' => ['nullable', 'string', 'max:20000'],
            'archivos' => ['nullable', 'array', 'max:20'],
            'archivos.*' => AdjuntoController::REGLAS_ARCHIVO,
        ]);
        $atencion = $siniestro->atenciones()->create(collect($d)->except('archivos')->all());
        AdjuntoController::guardarArchivos($request, $atencion, $request->input('tipo_documento'));

        if ($siniestro->estado === 'denunciado' || $siniestro->estado === 'abierto') {
            $siniestro->update(['estado' => 'en_tratamiento']);
        }

        return back()->with('ok', 'Atención agregada al historial.');
    }

    public function actualizarAtencion(Request $request, Atencion $atencion)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date'],
            'hora' => ['nullable', 'date_format:H:i'],
            'tipo' => ['required', 'string', 'max:40'],
            'profesional_id' => ['nullable', 'exists:profesionales,id'],
            'prestador' => ['nullable', 'string', 'max:160'],
            'detalle' => ['nullable', 'string', 'max:20000'],
        ]);
        $atencion->update($d);

        return back()->with('ok', 'Atención actualizada.');
    }

    public function eliminarAtencion(Atencion $atencion)
    {
        $atencion->adjuntos->each->delete();
        $atencion->delete();

        return back()->with('ok', 'Atención eliminada.');
    }

    // ---------- Gastos (no van a Caja) ----------
    public function agregarGasto(Request $request, Siniestro $siniestro)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date'],
            'concepto' => ['required', 'string', 'max:160'],
            'proveedor' => ['nullable', 'string', 'max:160'],
            'comprobante_numero' => ['nullable', 'string', 'max:60'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'atencion_id' => ['nullable', Rule::exists('atenciones', 'id')->where('siniestro_id', $siniestro->id)],
            'archivos' => ['nullable', 'array', 'max:10'],
            'archivos.*' => AdjuntoController::REGLAS_ARCHIVO,
        ]);
        $gasto = $siniestro->gastos()->create(collect($d)->except('archivos')->all());
        AdjuntoController::guardarArchivos($request, $gasto, 'Factura / comprobante');

        return back()->with('ok', 'Gasto agregado.');
    }

    public function eliminarGasto(GastoSiniestro $gasto)
    {
        $gasto->adjuntos->each->delete();
        $gasto->delete();

        return back()->with('ok', 'Gasto eliminado.');
    }

    // ---------- Legajo para pedir el reintegro ----------
    public function legajo(Siniestro $siniestro)
    {
        $siniestro->load(['jugador.tutores', 'jugador.coberturas.poliza.aseguradora', 'aseguradora', 'adjuntos', 'atenciones.adjuntos', 'atenciones.profesional', 'gastos.adjuntos', 'gastos.atencion']);

        return view('siniestros.legajo', ['s' => $siniestro, 'totalGastos' => (float) $siniestro->gastos->sum('monto')]);
    }

    /** ZIP con el resumen (HTML) y todos los archivos ordenados por carpeta. */
    public function zip(Siniestro $siniestro)
    {
        if (! class_exists(\ZipArchive::class)) {
            return back()->with('error', 'El servidor no tiene habilitada la extensión ZIP de PHP. Usá "Ver legajo" e imprimilo en PDF.');
        }
        $siniestro->load(['jugador.tutores', 'jugador.coberturas.poliza.aseguradora', 'aseguradora', 'adjuntos', 'atenciones.adjuntos', 'atenciones.profesional', 'gastos.adjuntos', 'gastos.atencion']);

        $nombre = 'Legajo_siniestro_'.$siniestro->id.'_'.Str::slug($siniestro->jugador->apellido.' '.$siniestro->jugador->nombre).'.zip';
        $tmp = tempnam(sys_get_temp_dir(), 'leg');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);

        $html = view('siniestros.legajo', ['s' => $siniestro, 'totalGastos' => (float) $siniestro->gastos->sum('monto'), 'paraZip' => true])->render();
        $zip->addFromString('00_Resumen.html', $html);

        $disco = Storage::disk('local');
        $agregar = function ($adjuntos, string $carpeta) use ($zip, $disco) {
            foreach ($adjuntos as $i => $a) {
                if ($disco->exists($a->ruta)) {
                    $zip->addFile($disco->path($a->ruta), $carpeta.'/'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT).'_'.Str::limit(Str::ascii($a->nombre_original), 80, ''));
                }
            }
        };
        $agregar($siniestro->adjuntos, '01_Siniestro');
        foreach ($siniestro->atenciones as $n => $at) {
            $agregar($at->adjuntos, '02_Atenciones/'.str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT).'_'.$at->fecha->format('Y-m-d').'_'.Str::slug($at->tipo));
        }
        foreach ($siniestro->gastos as $n => $g) {
            $agregar($g->adjuntos, '03_Comprobantes/'.str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT).'_'.$g->fecha->format('Y-m-d').'_'.Str::slug(Str::limit($g->concepto, 40, '')));
        }
        $zip->close();

        return response()->download($tmp, $nombre)->deleteFileAfterSend(true);
    }
}
