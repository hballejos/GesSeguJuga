<?php

namespace App\Http\Controllers;

use App\Models\Jugador;
use Illuminate\Http\Request;

/** Pantalla liviana para el celular: buscar por DNI y ver si tiene seguro y si debe cuota. */
class ConsultaController extends Controller
{
    public function index(Request $request)
    {
        $dni = preg_replace('/\D+/', '', (string) $request->query('dni', ''));
        $jugador = null;
        $resumen = null;

        if ($dni !== '') {
            $jugador = Jugador::with(['inscripciones' => fn ($q) => $q->where('activa', true), 'inscripciones.actividad', 'inscripciones.categoria'])
                ->where('dni', $dni)->first();

            if ($jugador) {
                $pendientes = $jugador->cuotasPendientes();
                $resumen = [
                    'cobertura' => $jugador->coberturaVigente(),
                    'seguro' => $jugador->resumenSeguro(),
                    'deuda' => (float) $pendientes->sum(fn ($c) => $c->saldo()),
                    'cuotas' => $pendientes->count(),
                    'periodos' => $pendientes->pluck('periodo')->unique()->map(fn ($p) => periodo_texto($p))->values(),
                ];
            }
        }

        return view('consulta', compact('dni', 'jugador', 'resumen'));
    }
}
