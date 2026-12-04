<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CajaMovimiento extends Model
{
    protected $table = 'caja_movimientos';

    protected $fillable = [
        'fecha', 'tipo', 'caja_categoria_id', 'medio', 'monto', 'descripcion',
        'jugador_id', 'pago_id', 'user_id', 'anulado',
    ];

    protected $casts = ['fecha' => 'date', 'monto' => 'decimal:2', 'anulado' => 'boolean'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CajaCategoria::class, 'caja_categoria_id');
    }

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
