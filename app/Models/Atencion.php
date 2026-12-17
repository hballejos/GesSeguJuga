<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Atencion extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Siniestros';

    public function auditoriaNombre(): string
    {
        return 'la atención del '.fecha($this->fecha).' del siniestro #'.$this->siniestro_id;
    }

    public function auditoriaJugadorId(): ?int
    {
        return \App\Models\Siniestro::whereKey($this->siniestro_id)->value('jugador_id');
    }

    protected $table = 'atenciones';

    public const TIPOS = ['Consulta', 'Guardia', 'Radiografía', 'Resonancia', 'Ecografía', 'Estudio', 'Kinesiología', 'Cirugía', 'Medicación', 'Otro'];

    protected $fillable = ['siniestro_id', 'fecha', 'hora', 'tipo', 'profesional_id', 'prestador', 'detalle'];

    protected $casts = ['fecha' => 'date'];

    public function siniestro(): BelongsTo
    {
        return $this->belongsTo(Siniestro::class);
    }

    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class);
    }

    /** Quién lo atendió: el profesional del listado y/o el texto libre. */
    public function atendidoPor(): string
    {
        $partes = array_filter([$this->profesional?->etiqueta(), $this->prestador]);

        return implode(' – ', $partes);
    }

    public function horaTexto(): string
    {
        return $this->hora ? substr((string) $this->hora, 0, 5).' hs' : '';
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(GastoSiniestro::class);
    }

    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->orderBy('id');
    }
}
