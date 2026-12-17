<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un listado de altas o de bajas mandado a la aseguradora. */
class SeguroEnvio extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Seguros';

    public function auditoriaNombre(): string
    {
        return 'el envío de '.$this->tipo.'s a la aseguradora ('.$this->cantidad.' jugadores)';
    }

    protected $table = 'seguro_envios';

    protected $fillable = ['tipo', 'poliza_id', 'fecha', 'cantidad', 'user_id'];

    protected $casts = ['fecha' => 'date'];

    public function poliza(): BelongsTo
    {
        return $this->belongsTo(Poliza::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function coberturas(): HasMany
    {
        return $this->hasMany(Cobertura::class, $this->tipo === 'baja' ? 'envio_baja_id' : 'envio_alta_id');
    }
}
