<?php

namespace App\Http\Controllers;

use App\Models\CajaMovimiento;
use App\Models\Cuota;
use App\Models\Jugador;
use App\Models\Poliza;
use App\Models\Siniestro;
use Illuminate\Support\Facades\DB;

class InicioController extends Controller
{
    public function index()
    {
        $hoy = now()->toDateString();
        $diasAviso = (int) cfg('dias_aviso_poliza', '30');
        $plazoDenuncia = (int) cfg('dias_plazo_denuncia', '5');
        $periodoActual = now()->format('Y-m');

        $activos = Jugador::where('estado', 'activo');

        $datos = [
            'jugadoresActivos' => (clone $activos)->count(),
            'sinSeguro' => (clone $activos)->whereDoesntHave('polizas', fn ($q) => $q->vigentes())->count(),
            'polizasPorVencer' => Poliza::with('jugador', 'aseguradora')
                ->whereBetween('hasta', [$hoy, now()->addDays($diasAviso)->toDateString()])
                ->whereHas('jugador', fn ($q) => $q->where('estado', 'activo'))
                ->orderBy('hasta')->limit(15)->get(),
            'deudaTotal' => (float) Cuota::sum(DB::raw('monto - pagado')),
            'deudores' => Cuota::whereColumn('pagado', '<', 'monto')->distinct('jugador_id')->count('jugador_id'),
            'cuotasMesGeneradas' => Cuota::where('periodo', $periodoActual)->exists(),
            'periodoActual' => $periodoActual,
            'cajaHoy' => CajaMovimiento::where('anulado', false)->whereDate('fecha', $hoy)
                ->selectRaw("medio, SUM(CASE WHEN tipo='ingreso' THEN monto ELSE 0 END) AS ingresos, SUM(CASE WHEN tipo='egreso' THEN monto ELSE 0 END) AS egresos")
                ->groupBy('medio')->get()->keyBy('medio'),
            'siniestrosAbiertos' => Siniestro::whereNotIn('estado', ['reintegrado', 'cerrado'])->count(),
            'sinDenunciar' => Siniestro::with('jugador')->whereNull('fecha_denuncia')
                ->whereNotIn('estado', ['reintegrado', 'cerrado'])->orderBy('fecha')->get(),
            'plazoDenuncia' => $plazoDenuncia,
            'respaldo' => auth()->user()->esAdmin() ? app(\App\Services\RespaldoService::class)->estado() : null,
        ];

        return view('inicio', $datos);
    }
}
