<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Póliza de una aseguradora (por ejemplo "SANCOR – Fútbol federado"), con las actividades que cubre y sus PDF. */
class Poliza extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Seguros';

    public function auditoriaNombre(): string
    {
        return 'la póliza '.$this->nombre.($this->numero ? ' N° '.$this->numero : '');
    }

    protected $table = 'polizas';

    protected $fillable = ['aseguradora_id', 'nombre', 'numero', 'vigencia_desde', 'vigencia_hasta', 'activa', 'notas'];

    protected $casts = ['vigencia_desde' => 'date', 'vigencia_hasta' => 'date', 'activa' => 'boolean'];

    public function aseguradora(): BelongsTo
    {
        return $this->belongsTo(Aseguradora::class);
    }

    public function actividades(): BelongsToMany
    {
        return $this->belongsToMany(Actividad::class, 'actividad_poliza')->orderBy('nombre');
    }

    public function coberturas(): HasMany
    {
        return $this->hasMany(Cobertura::class);
    }

    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->latest();
    }

    /** "SANCOR – Fútbol (N° 1234)" */
    public function titulo(): string
    {
        return ($this->aseguradora?->nombre ? $this->aseguradora->nombre.' – ' : '').$this->nombre
            .($this->numero ? ' (N° '.$this->numero.')' : '');
    }
}
