<?php

namespace App\Models\Concerns;

use App\Support\Auditor;

/**
 * Anota en la auditoría las altas, modificaciones y eliminaciones del modelo.
 * El modelo puede definir:
 *   - const AUDITORIA_MODULO = 'Jugadores'
 *   - auditoriaNombre(): string    cómo se nombra el registro ("jugador Pérez, Juan")
 *   - auditoriaJugadorId(): ?int    a qué jugador pertenece (para su historial)
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($m) {
            if ($m->auditoriaOmitida()) {
                return;
            }
            $cambios = Auditor::cambios($m, true);
            if (defined(get_class($m).'::AUDITORIA_IGNORAR')) {
                $cambios = array_diff_key($cambios, array_flip($m::AUDITORIA_IGNORAR));
            }
            Auditor::registrar('crear', $m->auditoriaModulo(), 'Cargó '.$m->auditoriaNombre(), $m, $cambios);
        });
        static::updated(function ($m) {
            if ($m->auditoriaOmitida()) {
                return;
            }
            $cambios = Auditor::cambios($m);
            if (defined(get_class($m).'::AUDITORIA_IGNORAR')) {
                $cambios = array_diff_key($cambios, array_flip($m::AUDITORIA_IGNORAR));
            }
            if ($cambios) {
                Auditor::registrar('modificar', $m->auditoriaModulo(), 'Modificó '.$m->auditoriaNombre(), $m, $cambios);
            }
        });
        static::deleted(function ($m) {
            if ($m->auditoriaOmitida()) {
                return;
            }
            Auditor::registrar('eliminar', $m->auditoriaModulo(), 'Eliminó '.$m->auditoriaNombre(), $m, Auditor::cambios($m, true));
        });
    }

    public function auditoriaOmitida(): bool
    {
        return method_exists($this, 'auditoriaOmitir') && $this->auditoriaOmitir();
    }

    public function auditoriaModulo(): string
    {
        return defined(static::class.'::AUDITORIA_MODULO') ? static::AUDITORIA_MODULO : class_basename($this);
    }

    public function auditoriaNombre(): string
    {
        return mb_strtolower(class_basename($this)).' #'.$this->getKey();
    }

    public function auditoriaJugadorId(): ?int
    {
        return isset($this->attributes['jugador_id']) ? (int) $this->attributes['jugador_id'] : null;
    }
}
