<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un período en que el jugador estuvo dado de alta (desde el alta hasta que pasó a históricos). */
class JugadorPeriodo extends Model
{
    protected $table = 'jugador_periodos';

    protected $fillable = ['jugador_id', 'alta', 'baja', 'motivo_baja', 'user_alta_id', 'user_baja_id'];

    protected $casts = ['alta' => 'date', 'baja' => 'date'];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function usuarioAlta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_alta_id');
    }

    public function usuarioBaja(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_baja_id');
    }
}
