<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = ['jugador_id', 'actividad_id', 'categoria_id', 'fecha_alta', 'activa', 'monto_especial'];

    protected $casts = [
        'fecha_alta' => 'date',
        'activa' => 'boolean',
        'monto_especial' => 'decimal:2',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class);
    }

    public function descripcion(): string
    {
        return $this->actividad?->nombre.($this->categoria ? ' – '.$this->categoria->nombre : '');
    }
}
