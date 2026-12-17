<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Jugadores';

    public function auditoriaNombre(): string
    {
        return 'la actividad '.($this->actividad?->nombre ?? '#'.$this->actividad_id).($this->categoria ? ' – '.$this->categoria->nombre : '').' de '.($this->jugador?->nombre_completo ?? 'jugador #'.$this->jugador_id);
    }

    protected $table = 'inscripciones';

    protected $fillable = ['jugador_id', 'actividad_id', 'categoria_id', 'fecha_alta', 'activa', 'fecha_baja', 'monto_especial'];

    protected $casts = [
        'fecha_alta' => 'date',
        'fecha_baja' => 'date',
        'activa' => 'boolean',
        'monto_especial' => 'decimal:2',
    ];

    /** Al desactivar una actividad se guarda la fecha de baja (para los informes). */
    protected static function booted(): void
    {
        static::saving(function (Inscripcion $i) {
            $activa = $i->getAttribute('activa'); // null = no se indicó (la base pone "activa")
            if ($activa === null) {
                return;
            }
            if (! $i->exists || $i->isDirty('activa')) {
                $i->fecha_baja = $activa ? null : ($i->fecha_baja ?? now()->toDateString());
            }
        });
    }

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
