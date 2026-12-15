<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Informes: cada uno arma una o más tablas (títulos, filas, totales) que se ven en pantalla,
 * se imprimen y se bajan en Excel. Para agregar uno: un método que devuelva el array y una entrada en INFORMES.
 */
class InformeController extends Controller
{
    public const INFORMES = [
        'jugadores' => ['Jugadores por actividad y categoría', 'Cuántos hay hoy en cada categoría, con y sin seguro, con deuda, por sexo.', false],
        'movimientos' => ['Altas y bajas de jugadores', 'Altas y bajas por actividad y categoría en un período.', true],
        'seguros' => ['Seguro: altas y bajas por póliza', 'Altas y bajas en el seguro por período, y asegurados al cierre.', true],
        'cobranza' => ['Cobranza', 'Lo cobrado por mes y medio de pago, y por actividad.', true],
        'siniestros' => ['Siniestros', 'Siniestros del período por estado, con gastos y reintegros.', true],
    ];

    public function index()
    {
        return view('informes.index', ['informes' => self::INFORMES]);
    }

    public function ver(Request $request, string $informe)
    {
        abort_unless(isset(self::INFORMES[$informe]), 404);
        [$titulo, $descripcion, $conPeriodo] = self::INFORMES[$informe];

        $desde = $this->fecha($request->query('desde')) ?? now()->startOfMonth();
        $hasta = $this->fecha($request->query('hasta')) ?? now()->endOfMonth();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $agrupar = $request->query('agrupar') === 'actividad' ? 'actividad' : 'categoria';

        $tablas = $this->$informe($desde->copy()->startOfDay(), $hasta->copy()->endOfDay(), $agrupar);

        if ($request->query('formato') === 'excel') {
            return $this->excel($tablas, $titulo, $conPeriodo ? $desde : null, $conPeriodo ? $hasta : null);
        }

        return view('informes.ver', compact('informe', 'titulo', 'descripcion', 'conPeriodo', 'desde', 'hasta', 'agrupar', 'tablas'));
    }

    // ---------- Informes ----------

    private function jugadores(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $hoy = now()->toDateString();
        $filas = DB::table('inscripciones as i')
            ->join('jugadores as j', 'j.id', '=', 'i.jugador_id')
            ->join('actividades as a', 'a.id', '=', 'i.actividad_id')
            ->leftJoin('categorias as c', 'c.id', '=', 'i.categoria_id')
            ->where('i.activa', true)->where('j.estado', 'activo')
            ->groupBy('a.nombre', ...($agrupar === 'categoria' ? ['c.nombre'] : []))
            ->orderBy('a.nombre')->when($agrupar === 'categoria', fn ($q) => $q->orderBy('c.nombre'))
            ->selectRaw('a.nombre AS actividad'.($agrupar === 'categoria' ? ', c.nombre AS categoria' : ''))
            ->selectRaw('COUNT(DISTINCT j.id) AS total')
            ->selectRaw("COUNT(DISTINCT CASE WHEN j.sexo = 'F' THEN j.id END) AS mujeres")
            ->selectRaw("COUNT(DISTINCT CASE WHEN j.sexo = 'M' THEN j.id END) AS varones")
            ->selectRaw('COUNT(DISTINCT CASE WHEN EXISTS (SELECT 1 FROM coberturas cb WHERE cb.jugador_id = j.id AND (cb.alta IS NULL OR cb.alta <= ?) AND (cb.baja IS NULL OR cb.baja > ?)) THEN j.id END) AS con_seguro', [$hoy, $hoy])
            ->selectRaw('COUNT(DISTINCT CASE WHEN EXISTS (SELECT 1 FROM cuotas cu WHERE cu.jugador_id = j.id AND cu.pagado < cu.monto) THEN j.id END) AS con_deuda')
            ->get();

        $cols = $agrupar === 'categoria' ? ['Actividad', 'Categoría'] : ['Actividad'];
        $datos = $filas->map(fn ($f) => array_merge(
            $agrupar === 'categoria' ? [$f->actividad, $f->categoria ?? '(sin categoría)'] : [$f->actividad],
            [(int) $f->total, (int) $f->con_seguro, (int) $f->total - (int) $f->con_seguro, (int) $f->con_deuda, (int) $f->mujeres, (int) $f->varones]
        ))->all();

        return [[
            'titulo' => 'Jugadores activos al '.now()->format('d/m/Y'),
            'columnas' => array_merge($cols, ['Jugadores', 'Con seguro', 'Sin seguro', 'Con deuda', 'Mujeres', 'Varones']),
            'filas' => $datos,
            'total' => $this->totales($datos, count($cols), 'Total (un jugador en dos actividades cuenta dos veces)'),
            'nota' => 'Total de jugadores activos distintos: '.DB::table('jugadores')->where('estado', 'activo')->count().'.',
        ]];
    }

    private function movimientos(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $porCat = $agrupar === 'categoria';
        $base = fn (string $campo) => DB::table('inscripciones as i')
            ->join('actividades as a', 'a.id', '=', 'i.actividad_id')
            ->leftJoin('categorias as c', 'c.id', '=', 'i.categoria_id')
            ->whereBetween("i.$campo", [$desde->toDateString(), $hasta->toDateString()])
            ->groupBy('a.nombre', ...($porCat ? ['c.nombre'] : []))
            ->selectRaw("a.nombre AS actividad, ".($porCat ? "COALESCE(c.nombre, '(sin categoría)')" : "''")." AS categoria, COUNT(*) AS n")
            ->get()->keyBy(fn ($f) => $f->actividad.'|'.$f->categoria);
        $altas = $base('fecha_alta');
        $bajas = $base('fecha_baja');

        $claves = $altas->keys()->merge($bajas->keys())->unique()->sort()->values();
        $datos = $claves->map(function ($k) use ($altas, $bajas, $porCat) {
            [$act, $cat] = explode('|', $k, 2);
            $a = (int) ($altas[$k]->n ?? 0);
            $b = (int) ($bajas[$k]->n ?? 0);

            return array_merge($porCat ? [$act, $cat] : [$act], [$a, $b, $a - $b]);
        })->all();
        $cols = $porCat ? ['Actividad', 'Categoría'] : ['Actividad'];

        $nuevos = DB::table('jugadores')->whereBetween('created_at', [$desde, $hasta])->count();
        $deBaja = DB::table('jugadores')->whereBetween('fecha_baja', [$desde->toDateString(), $hasta->toDateString()])->count();

        // Detalle: quiénes
        $detalle = DB::table('inscripciones as i')
            ->join('jugadores as j', 'j.id', '=', 'i.jugador_id')
            ->join('actividades as a', 'a.id', '=', 'i.actividad_id')
            ->leftJoin('categorias as c', 'c.id', '=', 'i.categoria_id')
            ->where(fn ($q) => $q->whereBetween('i.fecha_alta', [$desde->toDateString(), $hasta->toDateString()])
                ->orWhereBetween('i.fecha_baja', [$desde->toDateString(), $hasta->toDateString()]))
            ->orderBy('a.nombre')->orderBy('c.nombre')->orderBy('j.apellido')->orderBy('j.nombre')
            ->get(['j.apellido', 'j.nombre', 'j.dni', 'a.nombre as actividad', 'c.nombre as categoria', 'i.fecha_alta', 'i.fecha_baja'])
            ->map(fn ($f) => [
                $f->apellido.', '.$f->nombre, $f->dni, $f->actividad, $f->categoria ?? '',
                $f->fecha_alta >= $desde->toDateString() && $f->fecha_alta <= $hasta->toDateString() ? fecha($f->fecha_alta) : '',
                $f->fecha_baja && $f->fecha_baja >= $desde->toDateString() && $f->fecha_baja <= $hasta->toDateString() ? fecha($f->fecha_baja) : '',
            ])->all();

        return [
            [
                'titulo' => 'Altas y bajas en actividades',
                'columnas' => array_merge($cols, ['Altas', 'Bajas', 'Diferencia']),
                'filas' => $datos,
                'total' => $this->totales($datos, count($cols)),
                'nota' => "Jugadores nuevos cargados en el período: {$nuevos}. Jugadores que pasaron a baja: {$deBaja}.",
            ],
            ['titulo' => 'Detalle', 'columnas' => ['Jugador', 'DNI', 'Actividad', 'Categoría', 'Alta', 'Baja'], 'filas' => $detalle, 'total' => null],
        ];
    }

    private function seguros(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $d = $desde->toDateString();
        $h = $hasta->toDateString();
        $filas = DB::table('polizas as p')
            ->join('aseguradoras as s', 's.id', '=', 'p.aseguradora_id')
            ->orderBy('s.nombre')->orderBy('p.nombre')
            ->select('s.nombre as aseguradora', 'p.nombre', 'p.numero')
            ->selectRaw('(SELECT COUNT(*) FROM coberturas c WHERE c.poliza_id = p.id AND c.alta BETWEEN ? AND ?) AS altas', [$d, $h])
            ->selectRaw('(SELECT COUNT(*) FROM coberturas c WHERE c.poliza_id = p.id AND c.baja BETWEEN ? AND ?) AS bajas', [$d, $h])
            ->selectRaw('(SELECT COUNT(*) FROM coberturas c WHERE c.poliza_id = p.id AND (c.alta IS NULL OR c.alta <= ?) AND (c.baja IS NULL OR c.baja > ?)) AS asegurados', [$h, $h])
            ->get();
        $datos = $filas->map(fn ($f) => [$f->aseguradora, $f->nombre.($f->numero ? ' (N° '.$f->numero.')' : ''), (int) $f->altas, (int) $f->bajas, (int) $f->asegurados])->all();

        $envios = DB::table('seguro_envios as e')->leftJoin('polizas as p', 'p.id', '=', 'e.poliza_id')
            ->whereBetween('e.fecha', [$d, $h])->orderBy('e.fecha')
            ->get(['e.fecha', 'e.tipo', 'p.nombre', 'e.cantidad'])
            ->map(fn ($e) => [fecha($e->fecha), $e->tipo === 'baja' ? 'Bajas' : 'Altas', $e->nombre ?? '—', (int) $e->cantidad])->all();

        return [
            ['titulo' => 'Por póliza', 'columnas' => ['Aseguradora', 'Póliza', 'Altas', 'Bajas', 'Asegurados al '.fecha($h)], 'filas' => $datos, 'total' => $this->totales($datos, 2)],
            ['titulo' => 'Listados enviados a la aseguradora', 'columnas' => ['Fecha', 'Tipo', 'Póliza', 'Personas'], 'filas' => $envios, 'total' => null],
        ];
    }

    private function cobranza(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $porMes = DB::table('pagos')->where('anulado', false)->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw("DATE_FORMAT(fecha, '%Y-%m') AS mes")
            ->selectRaw("SUM(CASE WHEN medio = 'efectivo' THEN monto ELSE 0 END) AS efectivo")
            ->selectRaw("SUM(CASE WHEN medio <> 'efectivo' THEN monto ELSE 0 END) AS transferencia")
            ->selectRaw('SUM(monto) AS total, COUNT(*) AS recibos')
            ->groupBy('mes')->orderBy('mes')->get()
            ->map(fn ($f) => [periodo_texto($f->mes), (int) $f->recibos, (float) $f->efectivo, (float) $f->transferencia, (float) $f->total])->all();

        $porActividad = DB::table('cuota_pago as cp')
            ->join('pagos as p', 'p.id', '=', 'cp.pago_id')
            ->join('cuotas as c', 'c.id', '=', 'cp.cuota_id')
            ->leftJoin('inscripciones as i', 'i.id', '=', 'c.inscripcion_id')
            ->leftJoin('actividades as a', 'a.id', '=', 'i.actividad_id')
            ->where('p.anulado', false)->whereBetween('p.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw("COALESCE(a.nombre, 'Otros cargos (matrícula, ajustes)') AS actividad, SUM(cp.monto) AS total, COUNT(DISTINCT p.jugador_id) AS jugadores")
            ->groupBy('actividad')->orderBy('actividad')->get()
            ->map(fn ($f) => [$f->actividad, (int) $f->jugadores, (float) $f->total])->all();

        return [
            ['titulo' => 'Por mes', 'columnas' => ['Mes', 'Recibos', 'Efectivo', 'Transferencia', 'Total'], 'filas' => $porMes, 'total' => $this->totales($porMes, 1), 'pesos' => [2, 3, 4]],
            ['titulo' => 'Por actividad', 'columnas' => ['Actividad', 'Jugadores que pagaron', 'Cobrado'], 'filas' => $porActividad, 'total' => $this->totales($porActividad, 1, 'Total', [1]), 'pesos' => [2]],
        ];
    }

    private function siniestros(Carbon $desde, Carbon $hasta, string $agrupar): array
    {
        $estados = \App\Models\Siniestro::ESTADOS ?? [];
        $filas = DB::table('siniestros as s')->whereBetween('s.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw('s.estado, COUNT(*) AS cantidad, SUM(s.monto_reintegrado) AS reintegrado')
            ->selectRaw('SUM((SELECT COALESCE(SUM(g.monto), 0) FROM gastos_siniestro g WHERE g.siniestro_id = s.id)) AS gastos')
            ->selectRaw('SUM((SELECT COALESCE(SUM(g.monto), 0) FROM gastos_siniestro g WHERE g.siniestro_id = s.id AND g.reintegrable = 1)) AS reintegrable')
            ->groupBy('s.estado')->orderBy('s.estado')->get()
            ->map(fn ($f) => [$estados[$f->estado] ?? Str::ucfirst($f->estado), (int) $f->cantidad, (float) $f->gastos,
                (float) $f->gastos - (float) $f->reintegrable, (float) $f->reintegrable, (float) $f->reintegrado, max(0, (float) $f->reintegrable - (float) $f->reintegrado)])->all();

        $detalle = DB::table('siniestros as s')->join('jugadores as j', 'j.id', '=', 's.jugador_id')
            ->leftJoin('aseguradoras as a', 'a.id', '=', 's.aseguradora_id')
            ->whereBetween('s.fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('s.fecha')
            ->get(['s.fecha', 'j.apellido', 'j.nombre', 'a.nombre as aseguradora', 's.numero_siniestro', 's.estado', 's.fecha_denuncia'])
            ->map(fn ($f) => [fecha($f->fecha), $f->apellido.', '.$f->nombre, $f->aseguradora ?? '', $f->numero_siniestro ?? '',
                $f->fecha_denuncia ? fecha($f->fecha_denuncia) : 'sin denunciar', $estados[$f->estado] ?? $f->estado])->all();

        return [
            ['titulo' => 'Por estado', 'columnas' => ['Estado', 'Siniestros', 'Gastos', 'No reintegrable', 'A reintegrar', 'Reintegrado', 'Pendiente'], 'filas' => $filas, 'total' => $this->totales($filas, 1), 'pesos' => [2, 3, 4, 5, 6],
                'nota' => 'Los gastos no reintegrables (traslados, etc.) quedan a cargo del club y no cuentan en el pendiente.'],
            ['titulo' => 'Detalle', 'columnas' => ['Fecha', 'Jugador', 'Aseguradora', 'N° siniestro', 'Denuncia', 'Estado'], 'filas' => $detalle, 'total' => null],
        ];
    }

    // ---------- Auxiliares ----------

    /** Fila de totales: suma las columnas numéricas desde $desdeCol. */
    private function totales(array $filas, int $desdeCol, string $etiqueta = 'Total', array $excluir = []): ?array
    {
        if (! $filas) {
            return null;
        }
        $n = count($filas[0]);
        $t = array_fill(0, $n, '');
        $t[0] = $etiqueta;
        for ($c = $desdeCol; $c < $n; $c++) {
            $t[$c] = in_array($c, $excluir, true) ? '' : array_sum(array_column($filas, $c));
        }

        return $t;
    }

    private function fecha(?string $v): ?Carbon
    {
        try {
            return $v ? Carbon::createFromFormat('Y-m-d', $v)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function excel(array $tablas, string $titulo, ?Carbon $desde, ?Carbon $hasta)
    {
        $nombre = Str::slug($titulo.' '.($desde ? $desde->format('Y-m-d').' '.$hasta->format('Y-m-d') : now()->format('Y-m-d'))).'.csv';

        return response()->streamDownload(function () use ($tablas, $titulo, $desde, $hasta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $linea = fn (array $f) => fputcsv($out, array_map(fn ($v) => is_float($v) ? number_format($v, 2, ',', '') : (preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : (string) $v), $f), ';', '"', '');
            $linea([$titulo.($desde ? ' – del '.$desde->format('d/m/Y').' al '.$hasta->format('d/m/Y') : '')]);
            foreach ($tablas as $t) {
                $linea([]);
                $linea([$t['titulo']]);
                $linea($t['columnas']);
                foreach ($t['filas'] as $f) {
                    $linea($f);
                }
                if ($t['total']) {
                    $linea($t['total']);
                }
                if (! empty($t['nota'])) {
                    $linea([$t['nota']]);
                }
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
