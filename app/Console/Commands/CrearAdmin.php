<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CrearAdmin extends Command
{
    protected $signature = 'club:admin {email?} {--nombre=Administrador} {--si-falta : Solo si todavía no hay ningún administrador}';

    protected $description = 'Crea (o resetea la contraseña de) un usuario administrador';

    public function handle(): int
    {
        if ($this->option('si-falta') && User::where('rol', 'admin')->exists()) {
            $this->info('[OK] Ya existe un usuario administrador.');

            return self::SUCCESS;
        }
        $this->line('Creamos tu usuario administrador para entrar al sistema.');

        $email = $this->argument('email') ?: $this->ask('Email del administrador', 'admin@club.local');
        $clave = $this->secret('Contraseña (mínimo 8 caracteres)');
        if (! $clave || strlen($clave) < 8) {
            $this->error('La contraseña tiene que tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], [
            'name' => $this->option('nombre'),
            'password' => $clave,
            'rol' => 'admin',
            'activo' => true,
        ]);
        $this->info("Listo. Usuario administrador: {$email}");

        return self::SUCCESS;
    }
}
