<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Respaldo extends Model
{
    protected $table = 'respaldos';

    protected $fillable = ['destino', 'origen', 'estado', 'archivo', 'drive_id', 'bytes', 'clave_huella', 'mensaje', 'user_id', 'terminado_at'];

    protected $casts = ['terminado_at' => 'datetime', 'bytes' => 'integer'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tamanoTexto(): string
    {
        $b = $this->bytes;
        if ($b <= 0) {
            return '—';
        }
        if ($b < 1048576) {
            return number_format($b / 1024, 0, ',', '.').' KB';
        }

        return number_format($b / 1048576, 1, ',', '.').' MB';
    }

    public function destinoNombre(): string
    {
        return match ($this->destino) {
            'drive' => 'Google Drive',
            'restaurar' => 'Restauración',
            default => 'Servidor',
        };
    }
}
