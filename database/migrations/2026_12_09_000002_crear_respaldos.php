<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historial de copias de seguridad
        Schema::create('respaldos', function (Blueprint $table) {
            $table->id();
            $table->string('destino', 10);              // drive / local
            $table->string('origen', 12)->default('manual'); // manual / programada
            $table->string('estado', 10)->default('en_curso'); // en_curso / ok / error
            $table->string('archivo', 160)->nullable();
            $table->string('drive_id', 120)->nullable();
            $table->unsignedBigInteger('bytes')->default(0);
            $table->string('clave_huella', 16)->nullable(); // identifica con qué clave se cifró
            $table->text('mensaje')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terminado_at')->nullable();
            $table->timestamps();
            $table->index(['destino', 'estado', 'created_at']);
        });

        // Archivos adjuntos ya subidos a Drive (para subir solo lo nuevo o modificado)
        Schema::create('respaldo_archivos', function (Blueprint $table) {
            $table->id();
            $table->string('ruta', 255)->unique();
            $table->char('sha1', 40)->index();
            $table->unsignedBigInteger('tamano')->default(0);
            $table->unsignedBigInteger('mtime')->default(0);
            $table->string('drive_id', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respaldo_archivos');
        Schema::dropIfExists('respaldos');
    }
};
