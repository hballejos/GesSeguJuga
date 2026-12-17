<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un jugador asegurado en una póliza: desde el alta hasta la baja. */
class Cobertura extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Seguros';

    public function auditoriaNombre(): string
    {
        return 'el seguro de '.($this->jugador?->nombre_completo ?? 'jugador #'.$this->jugador_id).' en la póliza '.($this->poliza?->nombre ?? '#'.$this->poliza_id);
    }

    protected $table = 'coberturas';

    protected $fillable = ['jugador_id', 'poliza_id', 'aseguradora_id', 'numero', 'alta', 'baja', 'notas', 'envio_alta_id', 'envio_baja_id'];

    protected $casts = ['alta' => 'date', 'baja' => 'date'];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function poliza(): BelongsTo
    {
        return $this->belongsTo(Poliza::class);
    }

    public function aseguradora(): BelongsTo
    {
        return $this->belongsTo(Aseguradora::class);
    }

    public function envioAlta(): BelongsTo
    {
        return $this->belongsTo(SeguroEnvio::class, 'envio_alta_id');
    }

    public function envioBaja(): BelongsTo
    {
        return $this->belongsTo(SeguroEnvio::class, 'envio_baja_id');
    }

    /** Asegurado hoy: con alta y sin baja (o con baja futura). */
    public function scopeVigentes(Builder $q): Builder
    {
        $hoy = now()->toDateString();

        return $q->where(fn ($w) => $w->whereNull('alta')->orWhere('alta', '<=', $hoy))
            ->where(fn ($w) => $w->whereNull('baja')->orWhere('baja', '>', $hoy));
    }

    public function estaVigente(): bool
    {
        $hoy = now()->startOfDay();

        return (! $this->alta || $this->alta->lte($hoy)) && (! $this->baja || $this->baja->gt($hoy));
    }

    public function nombrePoliza(): string
    {
        return $this->poliza?->titulo() ?? trim(($this->aseguradora?->nombre ?? '').($this->numero ? ' (N° '.$this->numero.')' : ''));
    }
}
