<?php

namespace App\Services;

use App\Models\Cuota;
use App\Models\Inscripcion;
use App\Models\Tarifa;
use Carbon\Carbon;

class CuotaService
{
    /**
     * Busca la tarifa que corresponde a una inscripción en un período.
     * Prioridad: 1) tarifa de su categoría, 2) tarifa por rango de edad, 3) tarifa general de la actividad.
     * Dentro de cada grupo, la de "vigente desde" más reciente (que ya haya empezado).
     */
    public function tarifaPara(Inscripcion $insc, string $periodo): ?Tarifa
    {
        $inicio = Carbon::createFromFormat('Y-m-d', $periodo.'-01')->startOfDay();

        $tarifas = Tarifa::where('actividad_id', $insc->actividad_id)
            ->whereDate('vigente_desde', '<=', $inicio->copy()->endOfMonth())
            ->orderByDesc('vigente_desde')->orderByDesc('id')
            ->get();

        if ($insc->categoria_id) {
            $t = $tarifas->first(fn ($t) => (int) $t->categoria_id === (int) $insc->categoria_id);
            if ($t) {
                return $t;
            }
        }

        $nac = $insc->jugador?->fecha_nacimiento;
        if ($nac) {
            $edad = (int) $nac->diffInYears($inicio, true);
            $t = $tarifas->first(fn ($t) => ! $t->categoria_id
                && ($t->edad_desde !== null || $t->edad_hasta !== null)
                && $edad >= ($t->edad_desde ?? 0)
                && $edad <= ($t->edad_hasta ?? 200));
            if ($t) {
                return $t;
            }
        }

        return $tarifas->first(fn ($t) => ! $t->categoria_id && $t->edad_desde === null && $t->edad_hasta === null);
    }

    /** Monto final para la inscripción (null = no se encontró tarifa). */
    public function montoPara(Inscripcion $insc, string $periodo): ?float
    {
        $jugador = $insc->jugador;
        if ($jugador->exento) {
            return 0.0;
        }

        if ($insc->monto_especial !== null) {
            $base = (float) $insc->monto_especial;
        } else {
            $tarifa = $this->tarifaPara($insc, $periodo);
            if (! $tarifa) {
                return null;
            }
            $base = (float) $tarifa->monto;
        }

        $desc = (float) $jugador->descuento_pct;

        return round($base * (1 - $desc / 100), 2);
    }

    /**
     * Genera las cuotas de un período para todas las inscripciones activas de jugadores activos.
     * No duplica: si la cuota de esa inscripción y período ya existe, la saltea.
     *
     * @return array{creadas:int, existentes:int, exentos:int, sin_tarifa:array<int,string>}
     */
    public function generar(string $periodo): array
    {
        $finMes = Carbon::createFromFormat('Y-m-d', $periodo.'-01')->endOfMonth();
        $res = ['creadas' => 0, 'existentes' => 0, 'exentos' => 0, 'sin_tarifa' => []];

        Inscripcion::with(['jugador', 'actividad', 'categoria'])
            ->where('activa', true)
            ->whereDate('fecha_alta', '<=', $finMes)
            ->whereHas('jugador', fn ($q) => $q->where('estado', 'activo'))
            ->chunkById(200, function ($inscripciones) use ($periodo, &$res) {
                foreach ($inscripciones as $insc) {
                    if (Cuota::where('inscripcion_id', $insc->id)->where('periodo', $periodo)->exists()) {
                        $res['existentes']++;

                        continue;
                    }
                    $monto = $this->montoPara($insc, $periodo);
                    if ($monto === null) {
                        $res['sin_tarifa'][] = $insc->jugador->nombre_completo.' ('.$insc->descripcion().')';

                        continue;
                    }
                    if ($monto <= 0) {
                        $res['exentos']++;

                        continue;
                    }
                    Cuota::create([
                        'jugador_id' => $insc->jugador_id,
                        'inscripcion_id' => $insc->id,
                        'periodo' => $periodo,
                        'concepto' => 'Cuota '.$insc->descripcion(),
                        'monto' => $monto,
                    ]);
                    $res['creadas']++;
                }
            });

        return $res;
    }
}
