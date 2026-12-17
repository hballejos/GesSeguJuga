<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Llave de acceso (huella, cara o PIN del dispositivo) de un usuario. */
class Passkey extends Model
{
    use Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Usuarios';

    /** Cada ingreso actualiza el contador y la fecha: no es un cambio para anotar */
    public const AUDITORIA_IGNORAR = ['contador', 'ultimo_uso', 'clave_publica', 'credencial'];

    protected $fillable = ['user_id', 'nombre', 'credencial', 'clave_publica', 'contador', 'dispositivo', 'ultimo_uso'];

    protected $hidden = ['clave_publica'];

    protected $casts = ['ultimo_uso' => 'datetime', 'contador' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditoriaNombre(): string
    {
        return 'el ingreso con huella "'.$this->nombre.'" del usuario '.($this->user?->name ?? '#'.$this->user_id);
    }
}
