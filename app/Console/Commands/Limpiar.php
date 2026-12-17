<?php

namespace App\Console\Commands;

use App\Models\Adjunto;
use App\Services\RespaldoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deja en blanco partes del sistema para empezar a trabajar en serio (después de las pruebas).
 * No toca jugadores, tutores, actividades, tarifas, seguros, usuarios ni configuración.
 * Antes de borrar hace una copia completa en el servidor.
 *
 *   php artisan club:limpiar --cuotas --siniestros [--caja]
 */
class Limpiar extends Command
{
    protected $signature = 'club:limpiar
        {--cuotas : Cuotas, recibos (con sus comprobantes) y los ingresos de caja de esos cobros}
        {--siniestros : Siniestros con sus atenciones, gastos y archivos}
        {--caja : Además, TODOS los movimientos de caja y los cierres}';

    protected $description = 'Borra cuotas/recibos y/o siniestros de prueba (con copia previa)';

    public function handle(RespaldoService $respaldos): int
    {
        $cuotas = (bool) $this->option('cuotas');
        $siniestros = (bool) $this->option('siniestros');
        $caja = (bool) $this->option('caja');
        if (! $cuotas && ! $siniestros && ! $caja) {
            $this->error('Indicá qué borrar: --cuotas, --siniestros y/o --caja');

            return self::FAILURE;
        }

        // Qué se va a borrar
        $filas = [];
        if ($cuotas) {
            $filas[] = ['Cuotas', DB::table('cuotas')->count()];
            $filas[] = ['Recibos', DB::table('pagos')->count()];
            $filas[] = ['Comprobantes de recibos', Adjunto::where('adjuntable_type', 'pago')->count()];
            $filas[] = ['Ingresos de caja de esos cobros', DB::table('caja_movimientos')->whereNotNull('pago_id')->count()];
        }
        if ($siniestros) {
            $filas[] = ['Siniestros', DB::table('siniestros')->count()];
            $filas[] = ['Atenciones', DB::table('atenciones')->count()];
            $filas[] = ['Gastos de siniestros', DB::table('gastos_siniestro')->count()];
            $filas[] = ['Archivos de siniestros', Adjunto::whereIn('adjuntable_type', ['siniestro', 'atencion', 'gasto'])->count()];
        }
        if ($caja) {
            $filas[] = ['Movimientos de caja (todos)', DB::table('caja_movimientos')->count()];
            $filas[] = ['Cierres de caja', DB::table('caja_cierres')->count()];
        }
        $this->table(['Se borra', 'Cantidad'], $filas);
        $this->line('No se tocan jugadores, tutores, actividades, valores de cuota, seguros, usuarios ni configuración.');
        if ($cuotas) {
            $this->line('La numeración de recibos vuelve a empezar en 000001.');
        }

        if ($this->ask('Para confirmar escribí BORRAR') !== 'BORRAR') {
            $this->warn('Cancelado: no se borró nada.');

            return self::SUCCESS;
        }

        // Copia de seguridad antes de borrar
        $this->info('Haciendo una copia completa en el servidor antes de borrar…');
        $copia = $respaldos->copiaLocal('manual', null);
        if ($copia->estado !== 'ok') {
            $this->error('No se pudo hacer la copia previa ('.$copia->mensaje.'). No se borró nada.');

            return self::FAILURE;
        }
        $this->info('Copia guardada: '.$copia->archivo.' (Configuración → Copias de seguridad → Historial).');

        DB::transaction(function () use ($cuotas, $siniestros, $caja) {
            if ($cuotas) {
                Adjunto::where('adjuntable_type', 'pago')->get()->each->delete(); // borra también el archivo
                DB::table('caja_movimientos')->whereNotNull('pago_id')->delete();
                DB::table('cuota_pago')->delete();
                DB::table('pagos')->delete();
                DB::table('cuotas')->delete();
            }
            if ($siniestros) {
                Adjunto::whereIn('adjuntable_type', ['siniestro', 'atencion', 'gasto'])->get()->each->delete();
                DB::table('gastos_siniestro')->delete();
                DB::table('atenciones')->delete();
                DB::table('siniestros')->delete();
            }
            if ($caja) {
                DB::table('caja_movimientos')->delete();
                DB::table('caja_cierres')->delete();
            }
        });

        \App\Support\Auditor::registrar('limpieza', 'Sistema', 'Limpieza de datos desde la consola: '.implode(', ', array_keys(array_filter(['cuotas y recibos' => $this->option('cuotas'), 'siniestros' => $this->option('siniestros'), 'caja' => $this->option('caja')]))).'. Copia previa: '.$copia->archivo);
        $this->info('Listo. Ya se puede empezar a trabajar.');
        if ($cuotas) {
            $this->line('Para generar las cuotas del mes: Cuotas del mes → Generar.');
        }

        return self::SUCCESS;
    }
}
