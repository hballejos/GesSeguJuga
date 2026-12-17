<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ingreso con huella / cara / PIN del celular o la PC (llaves de acceso, WebAuthn). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passkeys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('nombre', 80);                       // "Celular de Héctor"
            $t->string('credencial', 255)->unique();        // id de la credencial (base64url)
            $t->text('clave_publica');                      // PEM
            $t->unsignedBigInteger('contador')->default(0); // signCount del autenticador
            $t->string('dispositivo', 255)->nullable();     // navegador / equipo donde se registró
            $t->timestamp('ultimo_uso')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passkeys');
    }
};
