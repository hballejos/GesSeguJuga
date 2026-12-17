<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Usuarios';

    public function auditoriaNombre(): string
    {
        return 'al usuario '.$this->name.' ('.$this->email.')';
    }

    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'rol', 'activo', 'debe_cambiar_clave'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'debe_cambiar_clave' => 'boolean',
        ];
    }

    /** Perfil (users.rol guarda la clave del perfil). */
    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'rol', 'clave');
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    /** ¿El perfil del usuario tiene este permiso? (ver App\Support\Permisos) */
    public function puede(string $permiso): bool
    {
        if (! $this->activo) {
            return false;
        }
        if ($this->esAdmin()) {
            return true;
        }

        return (bool) $this->perfil?->tiene($permiso);
    }

    /** ¿Tiene al menos uno de estos permisos? */
    public function puedeAlguno(array $permisos): bool
    {
        foreach ($permisos as $p) {
            if ($this->puede($p)) {
                return true;
            }
        }

        return false;
    }

    /** Email de "olvidé mi contraseña" en castellano. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\RestablecerClave($token));
    }

    /** Usuarios que solo usan la consulta por DNI: ven las pantallas en versión celular. */
    public function usaMovil(): bool
    {
        return ! $this->puede('inicio.ver') && $this->puede('consulta.dni');
    }

    public function rolNombre(): string
    {
        return $this->perfil?->nombre ?? $this->rol;
    }

    /** Pantalla a la que va después de entrar: el inicio, o la consulta por DNI si es solo para eso. */
    public function passkeys(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Passkey::class)->orderBy('nombre');
    }

    public function paginaInicial(): string
    {
        return match (true) {
            $this->puede('inicio.ver') => route('inicio'),
            $this->puede('consulta.dni') => route('consulta'),
            $this->puede('jugadores.ver') => route('jugadores.index'),
            default => route('mi-clave'),
        };
    }
}
