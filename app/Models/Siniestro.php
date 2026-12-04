<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Siniestro extends Model
{
    protected $table = 'siniestros';

    public const ESTADOS = [
        'abierto' => 'Abierto',
        'denunciado' => 'Denunciado al seguro',
        'en_tratamiento' => 'En tratamiento',
        'reintegro_solicitado' => 'Reintegro solicitado',
        'reintegrado' => 'Reintegrado',
        'cerrado' => 'Cerrado',
    ];

    protected $fillable = [
        'jugador_id', 'fecha', 'lugar', 'detalle', 'fecha_denuncia', 'aseguradora_id',
        'numero_siniestro', 'estado', 'monto_reintegrado',
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_denuncia' => 'date',
        'monto_reintegrado' => 'decimal:2',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function aseguradora(): BelongsTo
    {
        return $this->belongsTo(Aseguradora::class);
    }

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class)->orderBy('fecha')->orderBy('id');
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(GastoSiniestro::class)->orderBy('fecha')->orderBy('id');
    }

    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->orderBy('id');
    }

    public function totalGastos(): float
    {
        return (float) $this->gastos()->sum('monto');
    }

    public function estadoNombre(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function estaAbierto(): bool
    {
        return ! in_array($this->estado, ['reintegrado', 'cerrado'], true);
    }
}
