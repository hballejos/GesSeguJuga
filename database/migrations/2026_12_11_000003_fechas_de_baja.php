<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fecha en que un jugador pasa a "baja" y en que deja una actividad (para los informes de altas y bajas). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jugadores', function (Blueprint $t) {
            $t->date('fecha_baja')->nullable()->after('estado');
        });
        Schema::table('inscripciones', function (Blueprint $t) {
            $t->date('fecha_baja')->nullable()->after('activa');
        });
        // Lo que ya estaba de baja: se toma la fecha de la última modificación
        DB::table('jugadores')->where('estado', 'baja')->update(['fecha_baja' => DB::raw('DATE(COALESCE(updated_at, created_at))')]);
        DB::table('inscripciones')->where('activa', false)->update(['fecha_baja' => DB::raw('DATE(COALESCE(updated_at, created_at))')]);
    }

    public function down(): void
    {
        Schema::table('jugadores', fn (Blueprint $t) => $t->dropColumn('fecha_baja'));
        Schema::table('inscripciones', fn (Blueprint $t) => $t->dropColumn('fecha_baja'));
    }
};
