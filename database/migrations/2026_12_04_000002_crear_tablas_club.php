<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Configuración ----------
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->text('valor')->nullable();
            $table->timestamps();
        });

        // ---------- Actividades y categorías ----------
        Schema::create('actividades', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_id')->constrained('actividades')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['actividad_id', 'nombre']);
        });

        // ---------- Aseguradoras ----------
        Schema::create('aseguradoras', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('telefono', 60)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('contacto', 120)->nullable();
            $table->text('notas')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        // ---------- Jugadores y tutores ----------
        Schema::create('jugadores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('apellido', 80);
            $table->string('dni', 15)->unique();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('sexo', 1)->nullable(); // F / M / X
            $table->string('direccion', 160)->nullable();
            $table->string('localidad', 80)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('detalles')->nullable();
            $table->string('estado', 10)->default('activo'); // activo / baja
            $table->boolean('exento')->default(false);          // no paga cuota (becado, etc.)
            $table->decimal('descuento_pct', 5, 2)->default(0); // descuento por hermanos, etc.
            $table->timestamps();
            $table->index(['apellido', 'nombre']);
        });

        Schema::create('tutores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('apellido', 80)->nullable();
            $table->string('dni', 15)->nullable()->index();
            $table->string('telefono', 30)->nullable()->index();
            $table->string('email', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('jugador_tutor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('tutores')->cascadeOnDelete();
            $table->string('relacion', 20)->default('Tutor'); // Padre / Madre / Tutor / Otro
            $table->boolean('contacto_cobro')->default(false);
            $table->timestamps();
            $table->unique(['jugador_id', 'tutor_id']);
        });

        // Actividades que practica cada jugador (puede ser más de una)
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $table->foreignId('actividad_id')->constrained('actividades');
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();
            $table->date('fecha_alta');
            $table->boolean('activa')->default(true);
            $table->decimal('monto_especial', 12, 2)->nullable(); // reemplaza la tarifa (0 = no paga esta actividad)
            $table->timestamps();
        });

        // ---------- Seguros ----------
        Schema::create('polizas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $table->foreignId('aseguradora_id')->constrained('aseguradoras');
            $table->string('numero', 60)->nullable();
            $table->date('desde');
            $table->date('hasta');
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->index(['jugador_id', 'desde', 'hasta']);
        });

        // ---------- Cuotas ----------
        // Tarifa: por categoría, o por rango de edad, o general de la actividad.
        Schema::create('tarifas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_id')->constrained('actividades')->cascadeOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->cascadeOnDelete();
            $table->unsignedTinyInteger('edad_desde')->nullable();
            $table->unsignedTinyInteger('edad_hasta')->nullable();
            $table->decimal('monto', 12, 2);
            $table->date('vigente_desde');
            $table->timestamps();
        });

        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $table->foreignId('inscripcion_id')->nullable()->constrained('inscripciones')->nullOnDelete();
            $table->string('periodo', 7); // AAAA-MM
            $table->string('concepto', 120);
            $table->decimal('monto', 12, 2);
            $table->decimal('pagado', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['inscripcion_id', 'periodo']);
            $table->index(['jugador_id', 'periodo']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero')->unique(); // número de recibo correlativo
            $table->foreignId('jugador_id')->constrained('jugadores');
            $table->date('fecha');
            $table->string('medio', 15); // efectivo / transferencia
            $table->string('referencia', 120)->nullable(); // nro. de operación de la transferencia
            $table->decimal('monto', 12, 2);
            $table->string('token', 40)->unique(); // link público del recibo
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('anulado')->default(false);
            $table->string('motivo_anulacion', 200)->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('anulado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cuota_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('cuota_id')->constrained('cuotas')->cascadeOnDelete();
            $table->decimal('monto', 12, 2);
        });

        // ---------- Caja ----------
        Schema::create('caja_categorias', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10); // ingreso / egreso
            $table->string('nombre', 80);
            $table->boolean('sistema')->default(false); // "Cobro de cuota": la usa el sistema solo
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['tipo', 'nombre']);
        });

        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('tipo', 10); // ingreso / egreso
            $table->foreignId('caja_categoria_id')->constrained('caja_categorias');
            $table->string('medio', 15); // efectivo / transferencia
            $table->decimal('monto', 12, 2);
            $table->string('descripcion', 255)->nullable();
            $table->foreignId('jugador_id')->nullable()->constrained('jugadores')->nullOnDelete();
            $table->foreignId('pago_id')->nullable()->constrained('pagos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('anulado')->default(false);
            $table->timestamps();
            $table->index(['fecha', 'medio']);
        });

        Schema::create('caja_cierres', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->decimal('efectivo_sistema', 12, 2);
            $table->decimal('efectivo_contado', 12, 2);
            $table->decimal('diferencia', 12, 2);
            $table->decimal('transferencias', 12, 2);
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---------- Siniestros ----------
        Schema::create('siniestros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores');
            $table->date('fecha');
            $table->string('lugar', 160)->nullable();
            $table->longText('detalle');
            $table->date('fecha_denuncia')->nullable();
            $table->foreignId('aseguradora_id')->nullable()->constrained('aseguradoras')->nullOnDelete();
            $table->string('numero_siniestro', 60)->nullable();
            $table->string('estado', 25)->default('abierto');
            $table->decimal('monto_reintegrado', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('atenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siniestro_id')->constrained('siniestros')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('tipo', 40); // Consulta, Estudio, Kinesiología, Cirugía...
            $table->string('prestador', 160)->nullable();
            $table->text('detalle')->nullable();
            $table->timestamps();
        });

        // Gastos del siniestro: NO impactan en Caja (se usan para pedir el reintegro)
        Schema::create('gastos_siniestro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siniestro_id')->constrained('siniestros')->cascadeOnDelete();
            $table->foreignId('atencion_id')->nullable()->constrained('atenciones')->nullOnDelete();
            $table->date('fecha');
            $table->string('concepto', 160);
            $table->string('proveedor', 160)->nullable();
            $table->string('comprobante_numero', 60)->nullable();
            $table->decimal('monto', 12, 2);
            $table->timestamps();
        });

        // Archivos adjuntos (ficha del partido, recetas, estudios, comprobantes...)
        Schema::create('adjuntos', function (Blueprint $table) {
            $table->id();
            $table->morphs('adjuntable');
            $table->string('tipo_documento', 40)->nullable();
            $table->string('nombre_original', 200);
            $table->string('ruta', 255);
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('tamano')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'adjuntos', 'gastos_siniestro', 'atenciones', 'siniestros',
            'caja_cierres', 'caja_movimientos', 'caja_categorias',
            'cuota_pago', 'pagos', 'cuotas', 'tarifas',
            'polizas', 'inscripciones', 'jugador_tutor', 'tutores', 'jugadores',
            'aseguradoras', 'categorias', 'actividades', 'configuraciones',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
