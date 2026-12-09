<?php

namespace App\Console\Commands;

use App\Services\RespaldoService;
use Illuminate\Console\Command;

/**
 * Copias de seguridad desde la línea de comandos o la tarea programada del hosting.
 *
 *   php artisan club:respaldo --programado      (cada 15 minutos: hace la copia solo cuando corresponde)
 *   php artisan club:respaldo --destino=drive   (copia ya a Google Drive)
 *   php artisan club:respaldo --destino=local   (copia ya en el servidor)
 *
 * Con --programado no muestra nada si todo sale bien; si algo falla, lo escribe
 * (y el cPanel manda ese texto por email a la casilla configurada en "Trabajos de cron").
 */
class HacerRespaldo extends Command
{
    protected $signature = 'club:respaldo {--programado} {--destino=}';

    protected $description = 'Hace las copias de seguridad (Google Drive y servidor)';

    public function handle(RespaldoService $s): int
    {
        try {
            if ($this->option('programado')) {
                $hechas = $s->programado();
            } else {
                $destino = $this->option('destino') ?: 'drive';
                $hechas = [$destino === 'local' ? $s->copiaLocal('manual') : $s->copiaDrive('manual')];
            }
        } catch (\Throwable $e) {
            $this->error('Copia de seguridad: '.$e->getMessage());

            return self::FAILURE;
        }

        $falla = false;
        foreach ($hechas as $r) {
            if ($r->estado === 'ok') {
                if (! $this->option('programado')) {
                    $this->info("[OK] {$r->destinoNombre()}: {$r->archivo} ({$r->tamanoTexto()}). {$r->mensaje}");
                }
            } else {
                $falla = true;
                $this->error("Falló la copia en {$r->destinoNombre()}: {$r->mensaje}");
            }
        }

        return $falla ? self::FAILURE : self::SUCCESS;
    }
}
