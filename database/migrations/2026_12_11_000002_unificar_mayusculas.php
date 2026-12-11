<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Pasa los nombres ya cargados al criterio único ("Pérez de la Fuente"). No se puede deshacer (no cambia datos importantes). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['jugadores' => ['nombre', 'apellido', 'localidad'], 'tutores' => ['nombre', 'apellido']] as $tabla => $campos) {
            DB::table($tabla)->orderBy('id')->chunkById(300, function ($filas) use ($tabla, $campos) {
                foreach ($filas as $f) {
                    $cambios = [];
                    foreach ($campos as $c) {
                        if ($f->$c !== null && ($n = nombre_propio($f->$c)) !== $f->$c) {
                            $cambios[$c] = $n;
                        }
                    }
                    if ($f->email !== null && ($e = mb_strtolower(trim($f->email))) !== $f->email) {
                        $cambios['email'] = $e;
                    }
                    if ($cambios) {
                        DB::table($tabla)->where('id', $f->id)->update($cambios);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // Nada: los nombres quedan con el criterio nuevo.
    }
};
