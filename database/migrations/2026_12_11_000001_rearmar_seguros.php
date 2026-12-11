<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seguros, nuevo esquema:
 *  - polizas:          las pólizas de cada aseguradora (con PDF y las actividades que cubren)
 *  - actividad_poliza: qué actividades cubre cada póliza
 *  - coberturas:       cada jugador asegurado en una póliza (alta, y baja con fecha). Antes era la tabla "polizas".
 *  - seguro_envios:    cada listado de altas o bajas mandado a la aseguradora
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) La tabla vieja por jugador pasa a llamarse "coberturas"
        Schema::rename('polizas', 'coberturas');
        // Las claves foráneas conservan el nombre viejo ("polizas_..."): se renombran para que no choquen con la tabla nueva
        Schema::table('coberturas', function (Blueprint $t) {
            $t->dropForeign('polizas_jugador_id_foreign');
            $t->dropForeign('polizas_aseguradora_id_foreign');
        });
        Schema::table('coberturas', function (Blueprint $t) {
            $t->foreign('jugador_id')->references('id')->on('jugadores')->cascadeOnDelete();
            $t->foreign('aseguradora_id')->references('id')->on('aseguradoras');
        });

        // 2) Pólizas de las aseguradoras
        Schema::create('polizas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('aseguradora_id')->constrained('aseguradoras');
            $t->string('nombre', 120);
            $t->string('numero', 60)->nullable();
            $t->date('vigencia_desde')->nullable();
            $t->date('vigencia_hasta')->nullable();
            $t->boolean('activa')->default(true);
            $t->text('notas')->nullable();
            $t->timestamps();
        });
        Schema::create('actividad_poliza', function (Blueprint $t) {
            $t->foreignId('poliza_id')->constrained('polizas')->cascadeOnDelete();
            $t->foreignId('actividad_id')->constrained('actividades')->cascadeOnDelete();
            $t->primary(['poliza_id', 'actividad_id']);
        });
        Schema::create('seguro_envios', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 10); // alta | baja
            $t->foreignId('poliza_id')->nullable()->constrained('polizas')->nullOnDelete();
            $t->date('fecha');
            $t->unsignedInteger('cantidad')->default(0);
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // 3) Coberturas: alta, baja y a qué póliza pertenecen
        Schema::table('coberturas', function (Blueprint $t) {
            $t->foreignId('poliza_id')->nullable()->after('jugador_id')->constrained('polizas')->nullOnDelete();
            $t->date('baja')->nullable()->after('hasta');
            $t->foreignId('envio_alta_id')->nullable()->constrained('seguro_envios')->nullOnDelete();
            $t->foreignId('envio_baja_id')->nullable()->constrained('seguro_envios')->nullOnDelete();
            $t->index(['jugador_id', 'baja'], 'coberturas_jugador_baja_index');
        });

        // 4) Pasar los datos viejos: una póliza por cada aseguradora + número que había
        $hoy = now()->toDateString();
        $grupos = DB::table('coberturas')->select('aseguradora_id', 'numero')->distinct()->get();
        foreach ($grupos as $g) {
            $id = DB::table('polizas')->insertGetId([
                'aseguradora_id' => $g->aseguradora_id,
                'nombre' => $g->numero ? 'Póliza '.$g->numero : 'Póliza general',
                'numero' => $g->numero,
                'activa' => true,
                'notas' => 'Creada automáticamente con los datos anteriores: indicar qué actividades cubre.',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('coberturas')->where('aseguradora_id', $g->aseguradora_id)
                ->where(fn ($q) => $g->numero === null ? $q->whereNull('numero') : $q->where('numero', $g->numero))
                ->update(['poliza_id' => $id]);
        }
        // Lo que ya venció queda dado de baja en la fecha en que venció
        DB::table('coberturas')->whereNotNull('hasta')->where('hasta', '<', $hoy)->update(['baja' => DB::raw('hasta')]);

        // 5) "desde" pasa a ser la fecha de alta; "hasta" ya no se usa (asegurado hasta la baja)
        Schema::table('coberturas', function (Blueprint $t) {
            $t->date('alta')->nullable()->after('numero');
        });
        DB::table('coberturas')->update(['alta' => DB::raw('desde')]);
        DB::statement('ALTER TABLE coberturas DROP INDEX polizas_jugador_id_desde_hasta_index');
        Schema::table('coberturas', function (Blueprint $t) {
            $t->dropColumn(['desde', 'hasta']);
        });
    }

    public function down(): void
    {
        Schema::table('coberturas', function (Blueprint $t) {
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
        });
        DB::table('coberturas')->update(['desde' => DB::raw('alta'), 'hasta' => DB::raw("COALESCE(baja, '2099-12-31')")]);
        Schema::table('coberturas', function (Blueprint $t) {
            $t->index(['jugador_id', 'desde', 'hasta'], 'polizas_jugador_id_desde_hasta_index');
            $t->dropForeign(['poliza_id']);
            $t->dropForeign(['envio_alta_id']);
            $t->dropForeign(['envio_baja_id']);
            $t->dropIndex('coberturas_jugador_baja_index');
            $t->dropColumn(['poliza_id', 'baja', 'alta', 'envio_alta_id', 'envio_baja_id']);
        });
        Schema::dropIfExists('seguro_envios');
        Schema::dropIfExists('actividad_poliza');
        Schema::dropIfExists('polizas');
        Schema::table('coberturas', function (Blueprint $t) {
            $t->dropForeign(['jugador_id']);
            $t->dropForeign(['aseguradora_id']);
        });
        Schema::rename('coberturas', 'polizas');
        Schema::table('polizas', function (Blueprint $t) {
            $t->foreign('jugador_id')->references('id')->on('jugadores')->cascadeOnDelete();
            $t->foreign('aseguradora_id')->references('id')->on('aseguradoras');
        });
    }
};
