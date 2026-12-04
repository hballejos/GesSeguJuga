<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaCategoria extends Model
{
    protected $table = 'caja_categorias';

    public const COBRO_CUOTA = 'Cobro de cuota';

    protected $fillable = ['tipo', 'nombre', 'sistema', 'activa'];

    protected $casts = ['sistema' => 'boolean', 'activa' => 'boolean'];

    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class);
    }

    public static function cobroCuota(): self
    {
        return static::firstOrCreate(
            ['tipo' => 'ingreso', 'nombre' => self::COBRO_CUOTA],
            ['sistema' => true, 'activa' => true]
        );
    }
}
