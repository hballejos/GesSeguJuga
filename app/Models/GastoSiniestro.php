<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GastoSiniestro extends Model
{
    protected $table = 'gastos_siniestro';

    protected $fillable = ['siniestro_id', 'atencion_id', 'fecha', 'concepto', 'proveedor', 'comprobante_numero', 'monto'];

    protected $casts = ['fecha' => 'date', 'monto' => 'decimal:2'];

    public function siniestro(): BelongsTo
    {
        return $this->belongsTo(Siniestro::class);
    }

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class);
    }

    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->orderBy('id');
    }
}
