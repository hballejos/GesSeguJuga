<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'admin' => 'Administrador',
        'administrativo' => 'Administrativo',
        'consulta' => 'Consulta (celular)',
    ];

    protected $fillable = ['name', 'email', 'password', 'rol', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function esConsulta(): bool
    {
        return $this->rol === 'consulta';
    }

    public function rolNombre(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }
}
