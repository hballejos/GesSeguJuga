<?php

namespace App\Console\Commands;

use App\Models\RespaldoArchivo;
use App\Services\RespaldoService;
use App\Support\Respaldo\Cifrado;
use Illuminate\Console\Command;

/**
 * Recupera desde Google Drive los archivos adjuntos (estudios, recetas, fotos, logo).
 * Se usa DESPUÉS de restaurar la base, porque la base guarda el índice de qué archivo es cada uno.
 * Solo baja los que faltan o están distintos; se puede correr varias veces.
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

        try {
            $drive = $servicio->cliente();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $base = storage_path('app/private');
        $tmp = storage_path('app/private/respaldos/tmp_restaurar');
        @mkdir($tmp, 0700, true);
        $bajados = $iguales = $errores = 0;
        $barra = $this->output->createProgressBar($total);

        foreach (RespaldoArchivo::whereNotNull('drive_id')->orderBy('id')->cursor() as $a) {
            $barra->advance();
            $destino = $base.'/'.$a->ruta;
            if (str_contains($a->ruta, '..')) {
                $errores++;

                continue;
            }
            if (is_file($destino) && sha1_file($destino) === $a->sha1) {
                $iguales++;

                continue;
            }
            try {
                @mkdir(dirname($destino), 0755, true);
                $enc = $tmp.'/archivo.enc';
                $drive->descargar($a->drive_id, $enc);
                Cifrado::descifrarArchivo($enc, $destino.'.parcial', $clave);
                if (sha1_file($destino.'.parcial') !== $a->sha1) {
                    throw new \RuntimeException('el contenido no coincide');
                }
                rename($destino.'.parcial', $destino);
                $bajados++;
            } catch (\Throwable $e) {
                @unlink($destino.'.parcial');
                $errores++;
                $this->newLine();
                $this->warn("{$a->ruta}: ".$e->getMessage());
            }
            @unlink($tmp.'/archivo.enc');
        }
        $barra->finish();
        @rmdir($tmp);
        $this->newLine(2);
        $this->info("Recuperados: {$bajados}. Ya estaban bien: {$iguales}. Con error: {$errores}.");

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
