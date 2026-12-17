<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Configuración';

    public function auditoriaNombre(): string
    {
        return 'la categoría '.$this->nombre;
    }

    protected $table = 'categorias';

    protected $fillable = ['actividad_id', 'nombre', 'activa'];

    protected $casts = ['activa' => 'boolean'];

    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }
}
