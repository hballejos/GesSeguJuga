<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarifa extends Model
{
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
}
