<?php

namespace App\Models;

use App\Support\Permisos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perfil extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Usuarios';

    public function auditoriaNombre(): string
    {
        return 'el perfil "'.$this->nombre.'"';
    }

    protected $table = 'perfiles';

    protected $fillable = ['clave', 'nombre', 'permisos', 'sistema'];

    protected $casts = ['permisos' => 'array', 'sistema' => 'boolean'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol', 'clave');
    }

    public function esAdmin(): bool
    {
        return $this->clave === 'admin';
    }

    public function tiene(string $permiso): bool
    {
        return $this->esAdmin() || in_array($permiso, $this->permisos ?? [], true);
    }

    /** Lista de permisos válidos (descarta claves que ya no existen). */
    public function permisosValidos(): array
    {
        return $this->esAdmin() ? array_keys(Permisos::todos()) : array_values(array_filter($this->permisos ?? [], [Permisos::class, 'existe']));
    }
}
