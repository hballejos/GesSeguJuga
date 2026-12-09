<?php

namespace App\Console\Commands;

use App\Models\RespaldoArchivo;
use App\Services\RespaldoService;
use Illuminate\Console\Command;

/**
 * Recupera desde Google Drive los archivos adjuntos (estudios, recetas, fotos, logo).
 * Se usa DESPUÉS de restaurar la base, porque la base guarda el índice de qué archivo es cada uno.
 * Solo baja los que faltan o están distintos; se puede correr varias veces.
 * (Lo mismo hace el botón "Recuperar adjuntos desde Drive" del sistema.)
 */
class RestaurarAdjuntos extends Command
{
    protected $signature = 'club:restaurar-adjuntos';

    protected $description = 'Recupera los archivos adjuntos desde Google Drive (después de restaurar la base)';

    public function handle(RespaldoService $servicio): int
    {
        if (! $servicio->driveConectado()) {
            $this->error('Google Drive no está conectado. Entrá al sistema → Configuración → Copias de seguridad y conectalo con la MISMA cuenta de Google.');

            return self::FAILURE;
        }
        $total = RespaldoArchivo::whereNotNull('drive_id')->count();
        if ($total === 0) {
            $this->warn('La base no tiene registrados archivos en Drive. ¿Restauraste primero la base?');

            return self::SUCCESS;
        }
        $clave = $servicio->clave();
        if (! $clave || ! $this->confirm('¿Usar la clave de cifrado guardada en el sistema?', true)) {
            $clave = (string) $this->secret('Clave de cifrado del club');
        }

        $barra = $this->output->createProgressBar($total);
        try {
            [$bajados, $iguales, $errores] = $servicio->restaurarAdjuntosDrive($clave, fn () => $barra->advance());
        } catch (\Throwable $e) {
            $this->newLine();
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $barra->finish();
        $this->newLine(2);
        $this->info("Recuperados: {$bajados}. Ya estaban bien: {$iguales}. Con error: {$errores}.");
        if ($errores) {
            $this->warn('Los errores quedaron en storage/logs/laravel.log. Si la clave es incorrecta fallan todos.');
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
