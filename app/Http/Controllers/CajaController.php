<?php

namespace App\Http\Controllers;

use App\Models\CajaCategoria;
use App\Models\CajaCierre;
use App\Models\CajaMovimiento;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CajaController extends Controller
{
    public function index(Request $request)
    {
        $desde = $request->query('desde', now()->toDateString());
        $hasta = $request->query('hasta', $desde);

        $base = CajaMovimiento::whereBetween('fecha', [$desde, $hasta])
            ->when($request->filled('medio'), fn ($q) => $q->where('medio', $request->query('medio')))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->query('tipo')))
            ->when($request->filled('categoria'), fn ($q) => $q->where('caja_categoria_id', $request->query('categoria')));

        $movimientos = (clone $base)->with(['categoria', 'jugador', 'usuario', 'pago.adjuntos'])
            ->orderByDesc('fecha')->orderByDesc('id')->paginate(100)->withQueryString();

        // Totales del período por medio de pago (sin anulados)
        $totales = [];
        foreach (array_keys(Pago::MEDIOS) as $medio) {
            $ing = (float) (clone $base)->where('anulado', false)->where('medio', $medio)->where('tipo', 'ingreso')->sum('monto');
            $egr = (float) (clone $base)->where('anulado', false)->where('medio', $medio)->where('tipo', 'egreso')->sum('monto');
            $totales[$medio] = ['ingresos' => $ing, 'egresos' => $egr, 'neto' => $ing - $egr];
        }

        // Saldo acumulado histórico de efectivo (lo que debería haber en la caja física)
        $saldoEfectivo = $this->saldoEfectivoHasta(now()->toDateString());

        $categorias = CajaCategoria::where('activa', true)->orderBy('tipo')->orderBy('nombre')->get();

        return view('caja.index', compact('movimientos', 'totales', 'saldoEfectivo', 'categorias', 'desde', 'hasta'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'tipo' => ['required', Rule::in(['ingreso', 'egreso'])],
            'caja_categoria_id' => ['required', Rule::exists('caja_categorias', 'id')->where('tipo', $request->input('tipo'))->where('sistema', 0)],
            'medio' => ['required', Rule::in(array_keys(Pago::MEDIOS))],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'caja_categoria_id.exists' => 'Elegí una categoría que corresponda al tipo de movimiento. Los cobros de cuota se cargan desde "Cobrar".',
        ]);
        CajaMovimiento::create($d + ['user_id' => $request->user()->id]);

        return back()->with('ok', ucfirst($d['tipo']).' registrado.');
    }

    public function anular(CajaMovimiento $movimiento)
    {
        if ($movimiento->pago_id) {
            return back()->with('error', 'Este ingreso viene de un recibo: anulá el recibo y se anula solo.');
        }
        $movimiento->update(['anulado' => true]);

        return back()->with('ok', 'Movimiento anulado.');
    }

    // ---------- Cierres (arqueo de efectivo) ----------
    public function cierres(Request $request)
    {
        $fecha = $request->query('fecha', now()->toDateString());
        $delDia = CajaMovimiento::where('anulado', false)->whereDate('fecha', $fecha);

        $resumen = [
            'efectivo_ingresos' => (float) (clone $delDia)->where('medio', 'efectivo')->where('tipo', 'ingreso')->sum('monto'),
            'efectivo_egresos' => (float) (clone $delDia)->where('medio', 'efectivo')->where('tipo', 'egreso')->sum('monto'),
            'transferencias' => (float) (clone $delDia)->where('medio', 'transferencia')->where('tipo', 'ingreso')->sum('monto'),
            'saldo_efectivo' => $this->saldoEfectivoHasta($fecha),
        ];
        $cierres = CajaCierre::with('usuario')->orderByDesc('fecha')->orderByDesc('id')->paginate(30);

        return view('caja.cierres', compact('fecha', 'resumen', 'cierres'));
    }

    public function cerrar(Request $request)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'efectivo_contado' => ['required', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);
        $sistema = $this->saldoEfectivoHasta($d['fecha']);
        $transf = (float) CajaMovimiento::where('anulado', false)->whereDate('fecha', $d['fecha'])
            ->where('medio', 'transferencia')->where('tipo', 'ingreso')->sum('monto');

        CajaCierre::create([
            'fecha' => $d['fecha'],
            'efectivo_sistema' => $sistema,
            'efectivo_contado' => $d['efectivo_contado'],
            'diferencia' => round((float) $d['efectivo_contado'] - $sistema, 2),
            'transferencias' => $transf,
            'observaciones' => $d['observaciones'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('ok', 'Cierre de caja registrado.');
    }

    // ---------- Categorías de ingresos/egresos (admin) ----------
    public function categorias()
    {
        return view('config.caja', [
            'categorias' => CajaCategoria::withCount('movimientos')->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    public function guardarCategoria(Request $request)
    {
        $d = $request->validate([
            'tipo' => ['required', Rule::in(['ingreso', 'egreso'])],
            'nombre' => ['required', 'string', 'max:80', Rule::unique('caja_categorias', 'nombre')->where('tipo', $request->input('tipo'))],
        ]);
        CajaCategoria::create($d);

        return back()->with('ok', 'Categoría creada.');
    }

    public function actualizarCategoria(Request $request, CajaCategoria $categoria)
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('caja_categorias', 'nombre')->where('tipo', $categoria->tipo)->ignore($categoria->id)],
        ]);
        if ($categoria->sistema) {
            $d['nombre'] = $categoria->nombre; // la de "Cobro de cuota" no se renombra
        }
        $d['activa'] = $categoria->sistema ? true : $request->boolean('activa');
        $categoria->update($d);

        return back()->with('ok', 'Categoría actualizada.');
    }

    private function saldoEfectivoHasta(string $fecha): float
    {
        $q = CajaMovimiento::where('anulado', false)->where('medio', 'efectivo')->whereDate('fecha', '<=', $fecha);

        return (float) (clone $q)->where('tipo', 'ingreso')->sum('monto') - (float) (clone $q)->where('tipo', 'egreso')->sum('monto');
    }
}
