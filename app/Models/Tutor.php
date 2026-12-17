<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tutor extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Jugadores';

    public function auditoriaNombre(): string
    {
        return 'al tutor '.$this->apellido.', '.$this->nombre.($this->dni ? ' (DNI '.$this->dni.')' : '');
    }

    protected $table = 'tutores';

    protected $fillable = ['nombre', 'apellido', 'dni', 'telefono', 'email'];

    // ---------- Criterio único de mayúsculas (ver nombre_propio()) ----------
    public function setNombreAttribute($v): void
    {
        $this->attributes['nombre'] = nombre_propio($v);
    }

    public function setApellidoAttribute($v): void
    {
        $this->attributes['apellido'] = nombre_propio($v);
    }

    public function setEmailAttribute($v): void
    {
        $this->attributes['email'] = $v === null ? null : mb_strtolower(trim($v));
    }


    public const RELACIONES = ['Padre', 'Madre', 'Tutor', 'Abuelo/a', 'Otro'];

    public function jugadores(): BelongsToMany
    {
        return $this->belongsToMany(Jugador::class, 'jugador_tutor')
            ->withPivot(['id', 'relacion', 'contacto_cobro'])
            ->withTimestamps();
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }
}
