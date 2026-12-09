<?php

namespace App\Console\Commands;

use App\Support\Respaldo\Cifrado;
use Illuminate\Console\Command;

/** php artisan club:descifrar archivo.enc   → crea el archivo descifrado al lado. */
class Descifrar extends Command
{
    protected $signature = 'club:descifrar {archivo : Copia cifrada (.enc) bajada de Google Drive} {destino? : Archivo de salida}';

    protected $description = 'Descifra una copia de seguridad bajada de Google Drive';

    public function handle(): int
    {
        $origen = $this->argument('archivo');
        if (! is_file($origen)) {
            $this->error("No existe el archivo {$origen}");

            return self::FAILURE;
        }
        $destino = $this->argument('destino') ?: preg_replace('/\.enc$/', '', $origen);
        if ($destino === $origen) {
            $destino .= '.descifrado';
        }
        $clave = (string) $this->secret('Clave de cifrado del club');
        try {
            Cifrado::descifrarArchivo($origen, $destino, $clave);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Listo: {$destino}");

        return self::SUCCESS;
    }
}
