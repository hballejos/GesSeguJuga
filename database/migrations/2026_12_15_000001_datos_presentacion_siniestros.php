<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Datos que piden los formularios de denuncia y reintegro de las aseguradoras (por ahora SANCOR). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siniestros', function (Blueprint $t) {
            $t->time('hora')->nullable()->after('fecha');
            $t->json('testigos')->nullable()->after('detalle');
            $t->boolean('acta_policial')->nullable()->after('testigos');
            $t->string('accidentes_previos', 255)->nullable()->after('acta_policial');
        });
        Schema::table('gastos_siniestro', function (Blueprint $t) {
            $t->string('tipo', 40)->nullable()->after('fecha');
            $t->boolean('reintegrable')->default(true)->after('monto');
        });
        Schema::table('jugadores', function (Blueprint $t) {
            $t->string('codigo_postal', 10)->nullable()->after('localidad');
            $t->string('provincia', 60)->nullable()->after('codigo_postal');
        });
        Schema::table('aseguradoras', function (Blueprint $t) {
            $t->string('formato', 20)->nullable()->after('notas');      // formularios de presentación: sancor
            $t->json('no_reintegrables')->nullable()->after('formato'); // tipos de gasto que no reintegra
        });

        // SANCOR: sus formularios, y no reintegra traslados
        DB::table('aseguradoras')->where('nombre', 'like', '%sancor%')
            ->update(['formato' => 'sancor', 'no_reintegrables' => json_encode(['Traslado'])]);
        // Gastos ya cargados que son traslados
        DB::table('gastos_siniestro')->where(fn ($q) => $q->where('concepto', 'like', '%traslad%')->orWhere('concepto', 'like', '%remis%')->orWhere('concepto', 'like', '%ambulancia%'))
            ->update(['tipo' => 'Traslado', 'reintegrable' => false]);
    }

    public function down(): void
    {
        Schema::table('siniestros', fn (Blueprint $t) => $t->dropColumn(['hora', 'testigos', 'acta_policial', 'accidentes_previos']));
        Schema::table('gastos_siniestro', fn (Blueprint $t) => $t->dropColumn(['tipo', 'reintegrable']));
        Schema::table('jugadores', fn (Blueprint $t) => $t->dropColumn(['codigo_postal', 'provincia']));
        Schema::table('aseguradoras', fn (Blueprint $t) => $t->dropColumn(['formato', 'no_reintegrables']));
    }
};
