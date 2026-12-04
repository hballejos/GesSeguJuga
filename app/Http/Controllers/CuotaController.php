<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Cuota;
use App\Models\Jugador;
use App\Services\CuotaService;
use Illuminate\Http\Request;

class CuotaController extends Controller
{
    public function index(Request $request)
    {
        $periodo = $request->query('periodo', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            $periodo = now()->format('Y-m');
        }

        $resumen = Cuota::where('periodo', $periodo)
            ->selectRaw('COUNT(*) AS cantidad, COALESCE(SUM(monto),0) AS total, COALESCE(SUM(pagado),0) AS cobrado')
            ->first();

        $cuotas = Cuota::with('jugador')->where('periodo', $periodo)
            ->when($request->query('estado') === 'pendientes', fn ($q) => $q->whereColumn('pagado', '<', 'monto'))
            ->when($request->query('estado') === 'pagadas', fn ($q) => $q->whereColumn('pagado', '>=', 'monto'))
            ->join('jugadores', 'jugadores.id', '=', 'cuotas.jugador_id')
            ->orderBy('jugadores.apellido')->orderBy('jugadores.nombre')
            ->select('cuotas.*')
            ->paginate(50)->withQueryString();

        return view('cuotas.index', compact('periodo', 'resumen', 'cuotas'));
    }

    public function generar(Request $request, CuotaService $servicio)
    {
        $request->validate(['periodo' => ['required', 'regex:/^\d{4}-\d{2}$/']]);
        $r = $servicio->generar($request->input('periodo'));

        $msg = "Período ".periodo_texto($request->input('periodo')).": {$r['creadas']} cuota(s) generada(s)";
        if ($r['existentes']) {
            $msg .= ", {$r['existentes']} ya existían";
        }
        if ($r['exentos']) {
            $msg .= ", {$r['exentos']} exento(s)";
        }
        $msg .= '.';

        return redirect()->route('cuotas.index', ['periodo' => $request->input('periodo')])
            ->with('ok', $msg)
            ->with('sin_tarifa', $r['sin_tarifa']);
    }

    /** Listado de deudores con botón de WhatsApp. */
    public function deudores(Request $request)
    {
        $deudas = Cuota::whereColumn('pagado', '<', 'monto')
            ->selectRaw('jugador_id, SUM(monto - pagado) AS deuda, COUNT(*) AS cant_cuotas, MIN(periodo) AS desde')
            ->groupBy('jugador_id');

        $q = Jugador::joinSub($deudas, 'd', 'd.jugador_id', '=', 'jugadores.id')
            ->select('jugadores.*', 'd.deuda', 'd.cant_cuotas', 'd.desde')
            ->with('tutores')
            ->buscar($request->query('q'));

        if ($request->filled('actividad')) {
            $q->whereHas('inscripciones', fn ($i) => $i->where('actividad_id', $request->query('actividad')));
        }
        if ($request->filled('minimo')) {
            $q->where('d.cant_cuotas', '>=', (int) $request->query('minimo'));
        }

        $totalDeuda = (float) (clone $q)->sum('d.deuda');
        $jugadores = $q->orderByDesc('d.deuda')->paginate(50)->withQueryString();
        $actividades = Actividad::orderBy('nombre')->get();

        return view('cuotas.deudores', compact('jugadores', 'actividades', 'totalDeuda'));
    }

    /** Cargo manual (matrícula, cuota atrasada, ajuste...). */
    public function agregarManual(Request $request, Jugador $jugador)
    {
        $d = $request->validate([
            'periodo' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'concepto' => ['required', 'string', 'max:120'],
            'monto' => ['required', 'numeric', 'min:0.01'],
        ]);
        $jugador->cuotas()->create($d + ['inscripcion_id' => null, 'pagado' => 0]);

        return back()->with('ok', 'Cargo agregado.');
    }

    public function destroy(Cuota $cuota)
    {
        if ((float) $cuota->pagado > 0) {
            return back()->with('error', 'La cuota tiene pagos: primero anulá el recibo.');
        }
        $cuota->delete();

        return back()->with('ok', 'Cuota eliminada.');
    }
}
