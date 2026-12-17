<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarifa extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Configuración';

    public function auditoriaNombre(): string
    {
        return 'el valor de cuota #'.$this->id.' ('.pesos($this->monto).')';
    }

    protected $table = 'tarifas';

    protected $fillable = ['actividad_id', 'categoria_id', 'edad_desde', 'edad_hasta', 'monto', 'vigente_desde'];

    protected $casts = ['vigente_desde' => 'date', 'monto' => 'decimal:2'];

    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function aplicaA(): string
    {
        if ($this->categoria_id) {
            return 'Categoría '.$this->categoria?->nombre;
        }
        if ($this->edad_desde !== null || $this->edad_hasta !== null) {
            return 'Edad '.($this->edad_desde ?? 0).' a '.($this->edad_hasta ?? '99').' años';
        }

        return 'General (todos)';
    }

    /** Clave de "a quién se aplica" (misma actividad + categoría + rango de edad = misma tarifa en el tiempo). */
    public function claveAplica(): string
    {
        return $this->actividad_id.'|'.($this->categoria_id ?? '').'|'.($this->edad_desde ?? '').'|'.($this->edad_hasta ?? '');
    }

    /** La tarifa más reciente de cada actividad/categoría/rango (la que hay que aumentar). */
    public static function actuales(): \Illuminate\Support\Collection
    {
        return static::with('actividad', 'categoria')->orderByDesc('vigente_desde')->orderByDesc('id')->get()
            ->unique(fn ($t) => $t->claveAplica())
            ->sortBy(fn ($t) => [$t->actividad?->nombre, $t->categoria_id ? 1 : ($t->edad_desde !== null ? 2 : 0), $t->categoria?->nombre, $t->edad_desde])
            ->values();
    }
}
