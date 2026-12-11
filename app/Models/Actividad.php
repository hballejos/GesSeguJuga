<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Actividad extends Model
{
    protected $table = 'actividades';

    protected $fillable = ['nombre', 'activa'];

    protected $casts = ['activa' => 'boolean'];

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class)->orderBy('nombre');
    }

    public function tarifas(): HasMany
    {
        return $this->hasMany(Tarifa::class);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    public function polizas(): BelongsToMany
    {
        return $this->belongsToMany(Poliza::class, 'actividad_poliza')->where('polizas.activa', true);
    }
}
