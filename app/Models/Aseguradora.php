<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aseguradora extends Model
{
    protected $table = 'aseguradoras';

    protected $fillable = ['nombre', 'telefono', 'email', 'contacto', 'notas', 'activa'];

    protected $casts = ['activa' => 'boolean'];

    public function polizas(): HasMany
    {
        return $this->hasMany(Poliza::class)->orderBy('nombre');
    }

    public function coberturas(): HasMany
    {
        return $this->hasMany(Cobertura::class);
    }
}
