<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Pago extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Cuotas';

    public function auditoriaNombre(): string
    {
        return 'el recibo N° '.$this->numero.' de '.($this->jugador?->nombre_completo ?? 'jugador #'.$this->jugador_id).' ('.pesos($this->monto).')';
    }

    protected $table = 'pagos';

    public const MEDIOS = ['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia'];

    protected $fillable = [
        'numero', 'jugador_id', 'fecha', 'medio', 'referencia', 'monto', 'token', 'user_id',
        'anulado', 'motivo_anulacion', 'anulado_por', 'anulado_at',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
        'anulado' => 'boolean',
        'anulado_at' => 'datetime',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cuotas(): BelongsToMany
    {
        return $this->belongsToMany(Cuota::class, 'cuota_pago')->withPivot('monto')->orderBy('periodo');
    }

    public function movimiento(): HasOne
    {
        return $this->hasOne(CajaMovimiento::class);
    }

    /** Comprobante de la transferencia u otros archivos del cobro. */
    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->orderBy('id');
    }

    public function numeroFormateado(): string
    {
        return str_pad((string) $this->numero, 6, '0', STR_PAD_LEFT);
    }

    public function linkPublico(): string
    {
        return route('recibo.publico', $this->token);
    }
}
