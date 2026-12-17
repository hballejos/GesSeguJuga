<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Siniestro extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Siniestros';

    public function auditoriaNombre(): string
    {
        return 'el siniestro #'.$this->id.' de '.($this->jugador?->nombre_completo ?? 'jugador #'.$this->jugador_id).' (del '.fecha($this->fecha).')';
    }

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
        'jugador_id', 'fecha', 'hora', 'lugar', 'detalle', 'testigos', 'acta_policial', 'accidentes_previos',
        'fecha_denuncia', 'aseguradora_id', 'numero_siniestro', 'estado', 'monto_reintegrado',
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_denuncia' => 'date',
        'monto_reintegrado' => 'decimal:2',
        'testigos' => 'array',
        'acta_policial' => 'boolean',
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

    /** Gastos que la aseguradora reintegra / no reintegra (traslados, etc.). */
    public function totalReintegrable(): float
    {
        return (float) $this->gastos()->where('reintegrable', true)->sum('monto');
    }

    public function totalNoReintegrable(): float
    {
        return (float) $this->gastos()->where('reintegrable', false)->sum('monto');
    }

    /** "13:50" o null */
    public function horaTexto(): ?string
    {
        return $this->hora ? substr((string) $this->hora, 0, 5) : null;
    }

    /** @return array<int, array{nombre:string, domicilio:string}> */
    public function listaTestigos(): array
    {
        return array_values(array_filter((array) $this->testigos, fn ($t) => trim($t['nombre'] ?? '') !== ''));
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
