<?php

namespace App\Http\Controllers;

use App\Models\Cobertura;
use App\Models\Jugador;
use App\Models\Poliza;
use App\Models\SeguroEnvio;
use App\Services\SegurosService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Altas y bajas de seguro:
 *  1) El sistema arma la lista de altas pendientes (y la de bajas) por póliza.
 *  2) Se descarga o imprime el listado y se manda a la aseguradora.
 *  3) Se marcan todos juntos como asegurados (o dados de baja) con la fecha.
 */
class SeguroController extends Controller
{
    public function __construct(private SegurosService $seguros) {}

    public function index(Request $request)
    {
        $tab = in_array($request->query('ver'), ['altas', 'bajas', 'envios'], true) ? $request->query('ver') : 'altas';
        $polizaId = $request->integer('poliza') ?: null;
        [$actividadId, $categoriaId] = $this->filtroActividad($request);
        $altas = $this->seguros->altasPendientes($polizaId, $actividadId, $categoriaId);
        $bajas = $this->seguros->bajasPendientes($polizaId, $actividadId, $categoriaId);

        return view('seguros.index', [
            'tab' => $tab,
            'polizaId' => $polizaId,
            'actividadId' => $actividadId,
            'categoriaId' => $categoriaId,
            'filtro' => array_filter(['poliza' => $polizaId, 'actividad' => $actividadId, 'categoria' => $categoriaId]),
            'actividades' => \App\Models\Actividad::with('categorias')->orderBy('nombre')->get(),
            'polizas' => Poliza::with('aseguradora', 'actividades')->orderByDesc('activa')->orderBy('nombre')->get(),
            'altas' => $altas->groupBy(fn ($p) => $p->poliza->id),
            'bajas' => $bajas->groupBy(fn ($c) => $c->poliza_id ?: 0),
            'cantAltas' => $altas->count(),
            'cantBajas' => $bajas->count(),
            'envios' => $tab === 'envios' ? SeguroEnvio::with('poliza.aseguradora', 'usuario')->when($polizaId, fn ($q) => $q->where('poliza_id', $polizaId))->latest('fecha')->latest('id')->paginate(30)->withQueryString() : null,
        ]);
    }

    /** Marca como asegurados los elegidos (alta masiva). */
    public function altas(Request $request)
    {
        $d = $request->validate([
            'pares' => ['required', 'array', 'min:1'],
            'pares.*' => ['string', 'regex:/^\d+-\d+$/'],
            'fecha' => ['required', 'date'],
        ], ['pares.required' => 'Marcá al menos un jugador.']);
        $pares = array_map(fn ($p) => array_map('intval', explode('-', $p)), $d['pares']);
        $n = $this->seguros->darAlta($pares, $d['fecha'], $request->user()->id);

        return redirect()->route('seguros.index', ['ver' => 'altas'] + $this->filtroVolver($request))
            ->with('ok', "{$n} jugador(es) quedaron asegurados desde el ".fecha($d['fecha']).'.');
    }

    /** Da de baja los elegidos (baja masiva). */
    public function bajas(Request $request)
    {
        $d = $request->validate([
            'coberturas' => ['required', 'array', 'min:1'],
            'coberturas.*' => ['integer'],
            'fecha' => ['required', 'date'],
        ], ['coberturas.required' => 'Marcá al menos un jugador.']);
        $n = $this->seguros->darBaja($d['coberturas'], $d['fecha'], $request->user()->id);

        return redirect()->route('seguros.index', ['ver' => 'bajas'] + $this->filtroVolver($request))
            ->with('ok', "{$n} jugador(es) dados de baja del seguro el ".fecha($d['fecha']).'.');
    }

    /**
     * Listado para mandar a la aseguradora.
     *  - tipo=alta|baja: lo pendiente (antes de marcar)
     *  - envio={id}: un listado ya enviado
     *  formato=excel (CSV para Excel) | imprimir (para imprimir o guardar en PDF)
     */
    public function listado(Request $request)
    {
        $request->validate([
            'tipo' => ['nullable', Rule::in(['alta', 'baja'])],
            'envio' => ['nullable', 'integer'],
            'poliza' => ['nullable', 'integer'],
            'actividad' => ['nullable', 'integer'],
            'categoria' => ['nullable', 'integer'],
            'formato' => ['nullable', Rule::in(['excel', 'imprimir'])],
        ]);
        $polizaId = $request->integer('poliza') ?: null;
        [$actividadId, $categoriaId] = $this->filtroActividad($request);

        if ($request->filled('envio')) {
            $envio = SeguroEnvio::with('poliza.aseguradora')->findOrFail($request->integer('envio'));
            $tipo = $envio->tipo;
            $columna = $tipo === 'baja' ? 'envio_baja_id' : 'envio_alta_id';
            $filas = Cobertura::with(['jugador.inscripciones.actividad', 'jugador.inscripciones.categoria', 'poliza.aseguradora'])
                ->where($columna, $envio->id)
                ->when($actividadId, fn ($q) => $q->whereExists(fn ($e) => SegurosService::deLaActividad($e, $actividadId, $categoriaId)))
                ->get()
                ->map(fn ($c) => (object) ['jugador' => $c->jugador, 'poliza' => $c->poliza, 'fecha' => $tipo === 'baja' ? $c->baja : $c->alta]);
            $titulo = ($tipo === 'baja' ? 'Bajas' : 'Altas').' enviadas el '.fecha($envio->fecha);
            $polizas = collect([$envio->poliza])->filter();
        } else {
            $tipo = $request->query('tipo', 'alta');
            $filas = $tipo === 'baja'
                ? $this->seguros->bajasPendientes($polizaId, $actividadId, $categoriaId)->map(fn ($c) => (object) ['jugador' => $c->jugador, 'poliza' => $c->poliza, 'fecha' => null])
                : $this->seguros->altasPendientes($polizaId, $actividadId, $categoriaId)->map(fn ($p) => (object) ['jugador' => $p->jugador, 'poliza' => $p->poliza, 'fecha' => null]);
            $titulo = $tipo === 'baja' ? 'Solicitud de bajas' : 'Solicitud de altas';
            $polizas = $filas->pluck('poliza')->filter()->unique('id');
        }
        $filas = $filas->sortBy(fn ($f) => [$f->poliza?->nombre, $f->jugador->apellido, $f->jugador->nombre])->values();
        if ($actividadId) {
            $titulo .= ' — '.$this->textoFiltro($actividadId, $categoriaId);
        }

        if ($request->query('formato') === 'excel') {
            return $this->csv($filas, $tipo, $titulo);
        }

        return view('seguros.listado', compact('filas', 'tipo', 'titulo', 'polizas'));
    }

    /** Filtro por actividad y categoría (la categoría solo vale si es de esa actividad). @return array{0:?int,1:?int} */
    private function filtroActividad(Request $request): array
    {
        $act = $request->integer('actividad') ?: null;
        $cat = $act ? ($request->integer('categoria') ?: null) : null;
        if ($cat && ! \App\Models\Categoria::whereKey($cat)->where('actividad_id', $act)->exists()) {
            $cat = null;
        }

        return [$act, $cat];
    }

    private function filtroVolver(Request $request): array
    {
        return array_filter([
            'poliza' => $request->integer('poliza') ?: null,
            'actividad' => $request->integer('actividad') ?: null,
            'categoria' => $request->integer('categoria') ?: null,
        ]);
    }

    private function textoFiltro(int $actividadId, ?int $categoriaId): string
    {
        $a = \App\Models\Actividad::find($actividadId)?->nombre ?? '';
        $c = $categoriaId ? \App\Models\Categoria::find($categoriaId)?->nombre : null;

        return $a.($c ? ' – '.$c : '');
    }

    // ---------- Desde la ficha del jugador ----------
    public function altaJugador(Request $request, Jugador $jugador)
    {
        $d = $request->validate([
            'poliza_id' => ['required', 'exists:polizas,id'],
            'alta' => ['required', 'date'],
        ]);
        $n = $this->seguros->darAlta([[$jugador->id, (int) $d['poliza_id']]], $d['alta'], $request->user()->id);

        return back()->with($n ? 'ok' : 'error', $n ? 'Quedó asegurado desde el '.fecha($d['alta']).'.' : 'Ya estaba asegurado en esa póliza.');
    }

    public function bajaCobertura(Request $request, Cobertura $cobertura)
    {
        $d = $request->validate(['baja' => ['required', 'date', 'after_or_equal:'.($cobertura->alta?->toDateString() ?? '1900-01-01')]]);
        $n = $this->seguros->darBaja([$cobertura->id], $d['baja'], $request->user()->id);

        return back()->with($n ? 'ok' : 'error', $n ? 'Dado de baja del seguro el '.fecha($d['baja']).'.' : 'Ya estaba dado de baja.');
    }

    /** Corregir fechas o notas de una cobertura (por un error de carga). */
    public function actualizarCobertura(Request $request, Cobertura $cobertura)
    {
        $d = $request->validate([
            'alta' => ['required', 'date'],
            'baja' => ['nullable', 'date', 'after_or_equal:alta'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);
        $cobertura->update($d);

        return back()->with('ok', 'Seguro actualizado.');
    }

    public function eliminarCobertura(Cobertura $cobertura)
    {
        $cobertura->delete();

        return back()->with('ok', 'Registro de seguro eliminado.');
    }

    private function csv(Collection $filas, string $tipo, string $titulo)
    {
        $nombre = Str::slug($titulo.' '.now()->format('Y-m-d')).'.csv';
        $titulos = ['N°', 'Apellido', 'Nombre', 'DNI', 'Fecha de nacimiento', 'Sexo', 'Actividad / Categoría', 'Aseguradora', 'Póliza', 'N° de póliza',
            $tipo === 'baja' ? 'Fecha de baja' : 'Fecha de alta'];

        return response()->streamDownload(function () use ($filas, $titulos) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $titulos, ';', '"', '');
            foreach ($filas as $i => $f) {
                $j = $f->jugador;
                $act = $j->inscripciones->where('activa', true)
                    ->when($f->poliza && $f->poliza->relationLoaded('actividades') && $f->poliza->actividades->isNotEmpty(),
                        fn ($c) => $c->whereIn('actividad_id', $f->poliza->actividades->pluck('id')))
                    ->map(fn ($x) => $x->descripcion())->implode(' / ');
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : (string) $v, [
                    $i + 1, $j->apellido, $j->nombre, $j->dni, $j->fecha_nacimiento?->format('d/m/Y'), $j->sexo, $act,
                    $f->poliza?->aseguradora?->nombre, $f->poliza?->nombre, $f->poliza?->numero, $f->fecha ? fecha($f->fecha) : '',
                ]), ';', '"', '');
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
