<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Médicos, kinesiólogos, traumatólogos, centros de diagnóstico...
        Schema::create('profesionales', function (Blueprint $table) {
            $table->id();
            $table->string('apellido', 80);
            $table->string('nombre', 80)->nullable();
            $table->string('especialidad', 60); // Médico clínico, Traumatólogo, Kinesiólogo...
            $table->string('matricula', 40)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('lugar_atencion', 200)->nullable(); // consultorio / clínica / dirección
            $table->text('notas')->nullable(); // días y horarios, si trabaja con la aseguradora, etc.
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['especialidad', 'apellido']);
        });

        Schema::table('atenciones', function (Blueprint $table) {
            $table->time('hora')->nullable()->after('fecha');
            $table->foreignId('profesional_id')->nullable()->after('tipo')->constrained('profesionales')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('atenciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profesional_id');
            $table->dropColumn('hora');
        });
        Schema::dropIfExists('profesionales');
    }
};
