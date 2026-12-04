<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Poliza extends Model
{
    protected $table = 'polizas';

    protected $fillable = ['jugador_id', 'aseguradora_id', 'numero', 'desde', 'hasta', 'notas'];

    protected $casts = ['desde' => 'date', 'hasta' => 'date'];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function aseguradora(): BelongsTo
    {
        return $this->belongsTo(Aseguradora::class);
    }

    public function scopeVigentes(Builder $q, $fecha = null): Builder
    {
        $f = ($fecha ?? now())->toDateString();

        return $q->where('desde', '<=', $f)->where('hasta', '>=', $f);
    }

    public function estaVigente(): bool
    {
        $hoy = now()->startOfDay();

        return $this->desde->lte($hoy) && $this->hasta->gte($hoy);
    }
}
