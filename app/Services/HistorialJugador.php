<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Jugador;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Historial de todo lo que pasó con un jugador, de lo más nuevo a lo más viejo:
 * períodos en el club, actividades, seguro, siniestros, recibos, documentos
 * y los cambios que anotó la auditoría (quién y cuándo).
 */
class HistorialJugador
{
    /** @return Collection<int, array{fecha:Carbon, tipo:string, clase:string, texto:string, usuario:?string, url:?string, cambios:?array}> */
    public function eventos(Jugador $j, bool $conAuditoria = true): Collection
    {
        $j->loadMissing(['periodos.usuarioAlta', 'periodos.usuarioBaja', 'inscripciones.actividad', 'inscripciones.categoria',
            'coberturas.poliza.aseguradora', 'siniestros', 'pagos', 'adjuntos']);
        $ev = collect();
        $agregar = function ($fecha, string $tipo, string $clase, string $texto, ?string $usuario = null, ?string $url = null, ?array $cambios = null) use ($ev) {
            if ($fecha) {
                $ev->push(['fecha' => Carbon::parse($fecha), 'tipo' => $tipo, 'clase' => $clase, 'texto' => $texto, 'usuario' => $usuario, 'url' => $url, 'cambios' => $cambios]);
            }
        };

        foreach ($j->periodos as $p) {
            $agregar($p->alta, 'Período', 'ok', 'Alta en el período', $p->usuarioAlta?->name);
            if ($p->baja) {
                $agregar($p->baja, 'Período', 'gris', 'Pasó a históricos'.($p->motivo_baja ? ' — '.$p->motivo_baja : ''), $p->usuarioBaja?->name);
            }
        }
        foreach ($j->inscripciones as $i) {
            $agregar($i->fecha_alta, 'Actividad', 'azul', 'Empezó '.$i->descripcion());
            if ($i->fecha_baja) {
                $agregar($i->fecha_baja, 'Actividad', 'gris', 'Dejó '.$i->descripcion());
            }
        }
        foreach ($j->coberturas as $c) {
            $poliza = trim(($c->poliza?->aseguradora?->nombre ?? '').' '.($c->poliza?->nombre ?? ''));
            $agregar($c->alta, 'Seguro', 'ok', 'Alta en el seguro'.($poliza ? ' ('.$poliza.')' : ''));
            if ($c->baja) {
                $agregar($c->baja, 'Seguro', 'gris', 'Baja del seguro'.($poliza ? ' ('.$poliza.')' : ''));
            }
        }
        foreach ($j->siniestros as $s) {
            $agregar($s->fecha, 'Siniestro', 'mal', 'Siniestro: '.Str::limit((string) $s->detalle, 90).' — '.$s->estadoNombre(), null, route('siniestros.show', $s));
        }
        foreach ($j->pagos as $p) {
            $agregar($p->fecha, 'Cobro', $p->anulado ? 'gris' : 'azul', 'Recibo N° '.$p->numeroFormateado().' por '.pesos($p->monto).($p->anulado ? ' (anulado)' : ''), null, route('pagos.show', $p));
        }
        foreach ($j->adjuntos as $a) {
            $agregar($a->created_at, 'Documento', 'azul', 'Documento: '.($a->tipo_documento ?: $a->nombre_original));
        }

        if ($conAuditoria) {
            // Los cambios con usuario (datos modificados, eliminaciones, descargas...). Las altas ya figuran arriba.
            $registros = Auditoria::where('jugador_id', $j->id)
                ->whereNotIn('accion', ['crear', 'alta_periodo', 'baja_periodo'])
                ->orderByDesc('id')->limit(300)->get();
            foreach ($registros as $r) {
                $agregar($r->created_at, $r->modulo ?: 'Sistema', $r->accion === 'eliminar' ? 'mal' : 'gris', $r->descripcion, $r->usuario, null, $r->cambios);
            }
            // Quién cargó al jugador
            $alta = Auditoria::where('jugador_id', $j->id)->where('accion', 'crear')->where('modelo_type', 'jugador')->first();
            $agregar($alta?->created_at ?? $j->created_at, 'Jugador', 'azul', 'Se cargó en el sistema', $alta?->usuario);
        } else {
            $agregar($j->created_at, 'Jugador', 'azul', 'Se cargó en el sistema');
        }

        return $ev->sortByDesc(fn ($e) => $e['fecha']->format('YmdHis'))->values();
    }
}
