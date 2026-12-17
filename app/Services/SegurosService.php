<?php

namespace App\Services;

use App\Models\Cobertura;
use App\Models\Jugador;
use App\Models\Poliza;
use App\Models\SeguroEnvio;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de los seguros:
 *  - Cada póliza cubre una o más actividades.
 *  - Un jugador activo necesita estar dado de alta en cada póliza que cubre alguna actividad activa que hace
 *    (si dos actividades comparten póliza, va una sola vez).
 *  - Queda asegurado hasta la baja. Se da de baja cuando el jugador pasa a "baja" o deja la actividad que cubre la póliza.
 */
class SegurosService
{
    /**
     * Subconsulta: pólizas que el jugador necesita y en las que no está dado de alta.
     * $columnaJugador es la columna externa con el id del jugador (para usarla dentro de otra consulta).
     */
    public static function faltantes(string $columnaJugador = 'jugadores.id'): Builder
    {
        $hoy = now()->toDateString();

        return DB::table('inscripciones as si')
            ->join('actividad_poliza as sap', 'sap.actividad_id', '=', 'si.actividad_id')
            ->join('polizas as sp', 'sp.id', '=', 'sap.poliza_id')
            ->whereColumn('si.jugador_id', $columnaJugador)
            ->where('si.activa', true)
            ->where('sp.activa', true)
            ->whereNotExists(fn ($c) => $c->from('coberturas as sc')
                ->whereColumn('sc.jugador_id', 'si.jugador_id')
                ->whereColumn('sc.poliza_id', 'sap.poliza_id')
                ->where(fn ($b) => $b->whereNull('sc.baja')->orWhere('sc.baja', '>', $hoy))
                ->selectRaw('1'));
    }

    /** Pólizas que le corresponden al jugador según sus actividades activas. */
    public function requeridas(Jugador $jugador): Collection
    {
        $actividades = $jugador->inscripciones()->where('activa', true)->pluck('actividad_id');

        return Poliza::with('aseguradora')->where('activa', true)
            ->whereHas('actividades', fn ($a) => $a->whereIn('actividades.id', $actividades))
            ->orderBy('nombre')->get();
    }

    /**
     * Altas pendientes: jugadores activos que necesitan una póliza y no están dados de alta en ella.
     *
     * @return Collection<int, object{jugador: Jugador, poliza: Poliza}>
     */
    public function altasPendientes(?int $polizaId = null, ?int $actividadId = null, ?int $categoriaId = null): Collection
    {
        $hoy = now()->toDateString();
        $pares = DB::table('jugadores as j')
            ->join('inscripciones as i', 'i.jugador_id', '=', 'j.id')
            ->join('actividad_poliza as ap', 'ap.actividad_id', '=', 'i.actividad_id')
            ->join('polizas as p', 'p.id', '=', 'ap.poliza_id')
            ->where('j.estado', 'activo')->where('i.activa', true)->where('p.activa', true)
            ->when($polizaId, fn ($q) => $q->where('p.id', $polizaId))
            ->when($actividadId, fn ($q) => $q->where('i.actividad_id', $actividadId))
            ->when($categoriaId, fn ($q) => $q->where('i.categoria_id', $categoriaId))
            ->whereNotExists(fn ($c) => $c->from('coberturas as c')
                ->whereColumn('c.jugador_id', 'j.id')->whereColumn('c.poliza_id', 'p.id')
                ->where(fn ($b) => $b->whereNull('c.baja')->orWhere('c.baja', '>', $hoy))
                ->selectRaw('1'))
            ->select('j.id as jugador_id', 'p.id as poliza_id')->distinct()
            ->get();

        return $this->armarPares($pares);
    }

    /**
     * Bajas pendientes: asegurados que ya no corresponden (jugador dado de baja o que dejó la actividad de esa póliza).
     *
     * @return Collection<int, Cobertura> con ->motivo
     */
    public function bajasPendientes(?int $polizaId = null, ?int $actividadId = null, ?int $categoriaId = null): Collection
    {
        $hoy = now()->toDateString();

        return Cobertura::with(['jugador.inscripciones.actividad', 'jugador.inscripciones.categoria', 'poliza.aseguradora', 'aseguradora'])
            ->where(fn ($b) => $b->whereNull('baja')->orWhere('baja', '>', $hoy))
            ->when($polizaId, fn ($q) => $q->where('poliza_id', $polizaId))
            ->when($actividadId, fn ($q) => $q->whereExists(fn ($e) => self::deLaActividad($e, $actividadId, $categoriaId)))
            ->where(function ($w) {
                $w->whereHas('jugador', fn ($j) => $j->where('estado', '!=', 'activo'))
                    ->orWhere(function ($x) {
                        // la póliza tiene actividades y el jugador ya no hace ninguna de ellas
                        $x->whereNotNull('poliza_id')
                            ->whereExists(fn ($e) => $e->from('actividad_poliza as ap0')->whereColumn('ap0.poliza_id', 'coberturas.poliza_id')->selectRaw('1'))
                            ->whereNotExists(fn ($e) => $e->from('inscripciones as i')
                                ->join('actividad_poliza as ap', 'ap.actividad_id', '=', 'i.actividad_id')
                                ->whereColumn('i.jugador_id', 'coberturas.jugador_id')
                                ->whereColumn('ap.poliza_id', 'coberturas.poliza_id')
                                ->where('i.activa', true)
                                ->selectRaw('1'));
                    });
            })
            ->get()
            ->each(function (Cobertura $c) {
                $c->motivo = $c->jugador->estado !== 'activo' ? 'Jugador dado de baja' : 'Ya no hace la actividad de esta póliza';
            })
            ->sortBy(fn ($c) => [$c->poliza?->nombre, $c->jugador->apellido, $c->jugador->nombre])
            ->values();
    }

    /**
     * Filtro por actividad/categoría de una cobertura: el jugador hace (o hizo) esa actividad y la póliza la cubre.
     * Se usa dentro de whereExists sobre "coberturas".
     */
    public static function deLaActividad($e, int $actividadId, ?int $categoriaId)
    {
        return $e->from('inscripciones as fi')
            ->join('actividad_poliza as fap', 'fap.actividad_id', '=', 'fi.actividad_id')
            ->whereColumn('fi.jugador_id', 'coberturas.jugador_id')
            ->whereColumn('fap.poliza_id', 'coberturas.poliza_id')
            ->where('fi.actividad_id', $actividadId)
            ->when($categoriaId, fn ($q) => $q->where('fi.categoria_id', $categoriaId))
            ->selectRaw('1');
    }

    /**
     * Da de alta los pares jugador–póliza indicados (uno o muchos). Arma un envío por póliza.
     *
     * @param  array<int, array{0:int,1:int}>  $pares  [[jugador_id, poliza_id], ...]
     * @return int cantidad dada de alta
     */
    public function darAlta(array $pares, string $fecha, ?int $userId): int
    {
        $porPoliza = collect($pares)->groupBy(fn ($p) => (int) $p[1]);
        $n = 0;
        DB::transaction(function () use ($porPoliza, $fecha, $userId, &$n) {
            foreach ($porPoliza as $polizaId => $grupo) {
                $poliza = Poliza::find($polizaId);
                if (! $poliza) {
                    continue;
                }
                $envio = SeguroEnvio::create(['tipo' => 'alta', 'poliza_id' => $polizaId, 'fecha' => $fecha, 'user_id' => $userId]);
                $cant = 0;
                foreach ($grupo->pluck(0)->map(fn ($id) => (int) $id)->unique() as $jugadorId) {
                    $ya = Cobertura::where('jugador_id', $jugadorId)->where('poliza_id', $polizaId)
                        ->where(fn ($b) => $b->whereNull('baja')->orWhere('baja', '>', now()->toDateString()))->exists();
                    if ($ya || ! Jugador::whereKey($jugadorId)->exists()) {
                        continue;
                    }
                    Cobertura::create([
                        'jugador_id' => $jugadorId, 'poliza_id' => $polizaId, 'aseguradora_id' => $poliza->aseguradora_id,
                        'numero' => $poliza->numero, 'alta' => $fecha, 'envio_alta_id' => $envio->id,
                    ]);
                    $cant++;
                }
                $cant ? $envio->update(['cantidad' => $cant]) : $envio->delete();
                $n += $cant;
            }
        });

        return $n;
    }

    /**
     * Da de baja las coberturas indicadas con la fecha de baja. Arma un envío por póliza.
     *
     * @param  array<int,int>  $coberturaIds
     */
    public function darBaja(array $coberturaIds, string $fecha, ?int $userId): int
    {
        $n = 0;
        DB::transaction(function () use ($coberturaIds, $fecha, $userId, &$n) {
            $coberturas = Cobertura::whereIn('id', $coberturaIds)->whereNull('baja')->get()->groupBy('poliza_id');
            foreach ($coberturas as $polizaId => $grupo) {
                $envio = SeguroEnvio::create(['tipo' => 'baja', 'poliza_id' => $polizaId ?: null, 'fecha' => $fecha, 'user_id' => $userId, 'cantidad' => $grupo->count()]);
                Cobertura::whereIn('id', $grupo->pluck('id'))->update(['baja' => $fecha, 'envio_baja_id' => $envio->id, 'updated_at' => now()]);
                $n += $grupo->count();
            }
        });

        return $n;
    }

    /** Cantidades para el inicio y el menú. */
    public function contadores(): array
    {
        return ['altas' => $this->altasPendientes()->count(), 'bajas' => $this->bajasPendientes()->count()];
    }

    private function armarPares(Collection $pares): Collection
    {
        if ($pares->isEmpty()) {
            return collect();
        }
        $jugadores = Jugador::with(['inscripciones' => fn ($i) => $i->where('activa', true), 'inscripciones.actividad', 'inscripciones.categoria'])
            ->whereIn('id', $pares->pluck('jugador_id')->unique())->get()->keyBy('id');
        $polizas = Poliza::with('aseguradora', 'actividades')->whereIn('id', $pares->pluck('poliza_id')->unique())->get()->keyBy('id');

        return $pares->map(fn ($p) => (object) ['jugador' => $jugadores[$p->jugador_id], 'poliza' => $polizas[$p->poliza_id]])
            ->sortBy(fn ($p) => [$p->poliza->nombre, $p->jugador->apellido, $p->jugador->nombre])
            ->values();
    }
}
