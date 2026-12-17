<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CajaCierre extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Caja';

    public function auditoriaNombre(): string
    {
        return 'el cierre de caja del '.fecha($this->fecha);
    }

    protected $table = 'caja_cierres';

    protected $fillable = [
        'fecha', 'efectivo_sistema', 'efectivo_contado', 'diferencia', 'transferencias', 'observaciones', 'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'efectivo_sistema' => 'decimal:2',
        'efectivo_contado' => 'decimal:2',
        'diferencia' => 'decimal:2',
        'transferencias' => 'decimal:2',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
