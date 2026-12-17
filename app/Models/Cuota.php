<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cuota extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Cuotas';

    public function auditoriaNombre(): string
    {
        return 'la cuota '.($this->concepto ?: $this->periodo).' de '.($this->jugador?->nombre_completo ?? 'jugador #'.$this->jugador_id).' ('.pesos($this->monto).')';
    }

    protected $table = 'cuotas';

    protected $fillable = ['jugador_id', 'inscripcion_id', 'periodo', 'concepto', 'monto', 'pagado'];

    protected $casts = ['monto' => 'decimal:2', 'pagado' => 'decimal:2'];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function pagos(): BelongsToMany
    {
        return $this->belongsToMany(Pago::class, 'cuota_pago')->withPivot('monto');
    }

    public function saldo(): float
    {
        return round((float) $this->monto - (float) $this->pagado, 2);
    }

    public function estado(): string
    {
        if ($this->saldo() <= 0) {
            return 'pagada';
        }

        return (float) $this->pagado > 0 ? 'parcial' : 'pendiente';
    }

    public function periodoTexto(): string
    {
        return periodo_texto($this->periodo);
    }
}
