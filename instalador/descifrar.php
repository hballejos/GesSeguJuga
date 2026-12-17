<?php
/**
 * Descifra una copia de seguridad de Gestión de Clubes SIN tener el sistema instalado.
 * Sirve con cualquier PHP 8 (por ejemplo el de XAMPP):
 *
 *   php descifrar.php copia_2026-12-17_031700.zip.enc   (copia completa: base.sql.gz + archivos/)
 *   php descifrar.php base_2026-12-09_031700.sql.gz.enc (copias anteriores: solo la base)
 *
 * Pide la clave de cifrado del club y crea el archivo descifrado al lado
 * (base_...sql.gz se importa con phpMyAdmin; los adjuntos quedan como el archivo original).
 */
require __DIR__.'/../app/Support/Respaldo/Cifrado.php';

use App\Support\Respaldo\Cifrado;

if ($argc < 2) {
    fwrite(STDERR, "Uso: php descifrar.php ARCHIVO.enc [SALIDA]\n");
    exit(1);
}
$origen = $argv[1];
$destino = $argv[2] ?? preg_replace('/\.enc$/', '', $origen);
if ($destino === $origen) {
    $destino .= '.descifrado';
}
if (! is_file($origen)) {
    fwrite(STDERR, "No existe el archivo: {$origen}\n");
    exit(1);
}
echo 'Clave de cifrado del club: ';
$clave = rtrim((string) fgets(STDIN), "\r\n");
try {
    Cifrado::descifrarArchivo($origen, $destino, $clave);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
echo "Listo: {$destino}\n";
