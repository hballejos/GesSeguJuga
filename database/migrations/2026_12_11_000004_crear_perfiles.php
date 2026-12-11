<?php

use App\Support\Permisos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Perfiles configurables: qué puede ver y hacer cada usuario. users.rol guarda la clave del perfil. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles', function (Blueprint $t) {
            $t->id();
            $t->string('clave', 20)->unique();
            $t->string('nombre', 60);
            $t->json('permisos')->nullable();
            $t->boolean('sistema')->default(false); // los tres originales no se borran
            $t->timestamps();
        });
        $ahora = now();
        DB::table('perfiles')->insert([
            ['clave' => 'admin', 'nombre' => 'Administrador', 'permisos' => json_encode(array_keys(Permisos::todos())), 'sistema' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['clave' => 'administrativo', 'nombre' => 'Administrativo', 'permisos' => json_encode(Permisos::ADMINISTRATIVO), 'sistema' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['clave' => 'consulta', 'nombre' => 'Consulta (celular)', 'permisos' => json_encode(Permisos::CONSULTA), 'sistema' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('perfiles');
    }
};
