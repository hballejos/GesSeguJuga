<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - jugador_periodos: cada vez que un jugador se da de alta en el período y cuándo pasa a históricos.
 * - auditoria: lo que hace cada usuario (no se modifica ni se borra desde el sistema).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jugador_periodos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $t->date('alta');
            $t->date('baja')->nullable();
            $t->string('motivo_baja', 160)->nullable();
            $t->foreignId('user_alta_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('user_baja_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['jugador_id', 'baja']);
        });

        Schema::create('auditoria', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('usuario', 120)->nullable();      // nombre al momento (por si el usuario se borra)
            $t->string('accion', 30);                    // crear, modificar, eliminar, ingreso, ...
            $t->string('modulo', 40)->nullable();        // Jugadores, Cuotas, Seguros, ...
            $t->string('modelo_type', 40)->nullable();
            $t->unsignedBigInteger('modelo_id')->nullable();
            $t->unsignedBigInteger('jugador_id')->nullable(); // para el historial del jugador (sin clave foránea: el registro queda aunque se borre)
            $t->string('descripcion', 500);
            $t->json('cambios')->nullable();             // {campo: [antes, después]}
            $t->string('ip', 45)->nullable();
            $t->string('agente', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['created_at']);
            $t->index(['user_id', 'created_at']);
            $t->index(['jugador_id', 'created_at']);
            $t->index(['modelo_type', 'modelo_id']);
        });

        // Períodos de los jugadores que ya están cargados: desde su primera actividad (o desde que se cargaron)
        $altas = DB::table('inscripciones')->select('jugador_id', DB::raw('MIN(fecha_alta) AS alta'))->groupBy('jugador_id')->pluck('alta', 'jugador_id');
        DB::table('jugadores')->orderBy('id')->chunkById(500, function ($jugadores) use ($altas) {
            $filas = [];
            foreach ($jugadores as $j) {
                $alta = $altas[$j->id] ?? substr((string) $j->created_at, 0, 10) ?: now()->toDateString();
                $baja = $j->estado === 'baja' ? ($j->fecha_baja ?: substr((string) $j->updated_at, 0, 10)) : null;
                if ($baja && $baja < $alta) {
                    $baja = $alta;
                }
                $filas[] = ['jugador_id' => $j->id, 'alta' => $alta, 'baja' => $baja, 'created_at' => now(), 'updated_at' => now()];
            }
            DB::table('jugador_periodos')->insert($filas);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
        Schema::dropIfExists('jugador_periodos');
    }
};
