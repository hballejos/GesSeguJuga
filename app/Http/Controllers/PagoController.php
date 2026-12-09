<?php

namespace App\Http\Controllers;

use App\Models\Jugador;
use App\Models\Pago;
use App\Services\CobroService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    /** Pantalla "Cobrar": buscar por DNI (también se llega desde Caja). */
    public function buscar(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $resultados = collect();
        if ($q !== '') {
            $soloDigitos = preg_replace('/\D+/', '', $q);
            if ($soloDigitos !== '' && $soloDigitos === $q) {
                $exacto = Jugador::where('dni', $soloDigitos)->first();
                if ($exacto) {
                    return redirect()->route('pagos.create', $exacto);
                }
            }
            $resultados = Jugador::conResumen()->buscar($q)->orderBy('apellido')->limit(30)->get();
        }

        return view('pagos.buscar', compact('q', 'resultados'));
    }

    public function create(Jugador $jugador)
    {
        $jugador->load('tutores');

        return view('pagos.create', [
            'jugador' => $jugador,
            'pendientes' => $jugador->cuotasPendientes(),
        ]);
    }

    public function store(Request $request, Jugador $jugador, CobroService $cobros)
    {
        $d = $request->validate([
            'importes' => ['required', 'array'],
            'importes.*' => ['nullable', 'numeric', 'min:0'],
            'medio' => ['required', Rule::in(array_keys(Pago::MEDIOS))],
            'referencia' => ['nullable', 'required_if:medio,transferencia', 'string', 'max:120'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'archivos' => ['nullable', 'array', 'max:3'],
            'archivos.*' => AdjuntoController::REGLAS_ARCHIVO,
        ], [
            'referencia.required_if' => 'Para transferencias cargá el número de operación o una referencia.',
        ]);

        $pago = $cobros->cobrar($jugador, $d['importes'], $d['medio'], $d['fecha'], $d['referencia'] ?? null, $request->user()->id);
        AdjuntoController::guardarArchivos($request, $pago, 'Comprobante de transferencia');

        return redirect()->route('pagos.show', $pago)->with('ok', 'Cobro registrado. Recibo N° '.$pago->numeroFormateado().'.');
    }

    public function index(Request $request)
    {
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', now()->toDateString());

        $pagos = Pago::with(['jugador', 'usuario'])->withCount('adjuntos')
            ->whereBetween('fecha', [$desde, $hasta])
            ->when($request->filled('medio'), fn ($q) => $q->where('medio', $request->query('medio')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('jugador', fn ($j) => $j->buscar($request->query('q'))))
            ->orderByDesc('numero')->paginate(50)->withQueryString();

        return view('pagos.index', compact('pagos', 'desde', 'hasta'));
    }

    public function show(Pago $pago)
    {
        $pago->load(['jugador.tutores', 'cuotas', 'usuario', 'adjuntos']);

        return view('pagos.show', compact('pago'));
    }

    /** Recibo público (link que se manda por WhatsApp). No requiere usuario. */
    public function publico(string $token)
    {
        $pago = Pago::with(['jugador', 'cuotas'])->where('token', $token)->firstOrFail();

        return view('pagos.recibo', compact('pago'));
    }

    public function anular(Request $request, Pago $pago, CobroService $cobros)
    {
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);
        $cobros->anular($pago, $d['motivo'], $request->user()->id);

        return back()->with('ok', 'Recibo anulado. Las cuotas volvieron a quedar pendientes y el ingreso de caja quedó anulado.');
    }
}
