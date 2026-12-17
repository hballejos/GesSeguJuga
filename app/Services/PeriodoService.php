<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\Jugador;
use App\Support\Auditor;
use Illuminate\Support\Facades\DB;

/**
 * Jugadores del período (activos) e históricos (todos los demás, con sus datos guardados).
 *  - darAlta(): un histórico vuelve a jugar → activo, período abierto, actividad, y queda pendiente de alta en el seguro.
 *  - pasarAHistoricos(): deja de jugar → se cierra el período y sus actividades; el seguro queda como baja pendiente.
 * El período (jugador_periodos) se abre y se cierra solo desde Jugador::booted() al cambiar el estado.
 */
class PeriodoService
{
    /**
     * @param  string  $modo  'anterior' = las mismas actividades que tenía la última vez; 'elegida' = $actividadId/$categoriaId
     */
    public function darAlta(Jugador $j, string $modo, ?int $actividadId, ?int $categoriaId, ?string $fecha = null): string
    {
        $fecha = $fecha ?: now()->toDateString();

        return DB::transaction(function () use ($j, $modo, $actividadId, $categoriaId, $fecha) {
            $actividades = [];
            if ($modo === 'elegida' && $actividadId) {
                $actividades[] = [$actividadId, $categoriaId];
            } else {
                // Las que tenía activas al pasar a históricos (las de la última fecha de baja)
                $ultima = $j->inscripciones()->max('fecha_baja');
                if ($ultima) {
                    foreach ($j->inscripciones()->whereDate('fecha_baja', $ultima)->get() as $i) {
                        $actividades[] = [$i->actividad_id, $i->categoria_id];
                    }
                }
            }

            $j->fechaAltaPeriodo = $fecha;
            $j->estado = 'activo';
            $j->save();

            $nombres = [];
            foreach ($actividades as [$act, $cat]) {
                $i = $j->inscripciones()->where('actividad_id', $act)->orderByDesc('activa')->orderByDesc('id')->first() ?? new Inscripcion(['jugador_id' => $j->id, 'actividad_id' => $act]);
                $i->categoria_id = $cat;
                if (! $i->exists || ! $i->activa) {
                    $i->fecha_alta = $fecha;
                    $i->fecha_baja = null;
                }
                $i->activa = true;
                $i->save();
                $nombres[] = $i->load('actividad', 'categoria')->descripcion();
            }

            return $nombres ? implode(', ', $nombres) : 'sin actividad';
        });
    }

    public function pasarAHistoricos(Jugador $j, ?string $fecha = null, ?string $motivo = null): void
    {
        $fecha = $fecha ?: now()->toDateString();
        DB::transaction(function () use ($j, $fecha, $motivo) {
            foreach ($j->inscripciones()->where('activa', true)->get() as $i) {
                $i->activa = false;
                $i->fecha_baja = $fecha;
                $i->save();
            }
            $j->motivoBaja = $motivo;
            $j->fecha_baja = $fecha;
            $j->estado = 'baja';
            $j->save();
        });
    }

    /** Inicio de período: todos los activos pasan a históricos. Devuelve cuántos. */
    public function todosAHistoricos(?string $motivo, ?string $fecha = null): int
    {
        $fecha = $fecha ?: now()->toDateString();
        $n = 0;
        Auditor::sinRegistrar(function () use (&$n, $fecha, $motivo) {
            Jugador::where('estado', 'activo')->orderBy('id')->chunkById(200, function ($jugadores) use (&$n, $fecha, $motivo) {
                foreach ($jugadores as $j) {
                    $this->pasarAHistoricos($j, $fecha, $motivo);
                    $n++;
                }
            });
        });
        Auditor::registrar('baja_periodo', 'Jugadores', "Pasó a TODOS los jugadores activos a históricos ({$n} jugadores) — ".($motivo ?: 'inicio de período'), null, ['jugadores' => [null, (string) $n], 'fecha' => [null, fecha($fecha)]]);

        return $n;
    }
}
