<?php
// Uso: php activar_extension.php zip
// Activa "extension=zip" en el php.ini en uso, sin duplicarla (guarda una copia antes).
$ext = preg_replace('/[^a-z_]/', '', strtolower($argv[1] ?? ''));
$ini = php_ini_loaded_file();
if ($ext === '' || ! $ini || ! is_writable($ini)) {
    fwrite(STDERR, "No se puede modificar el php.ini ($ini). Ejecuta el instalador como administrador.\n");
    exit(1);
}
$texto = file_get_contents($ini);
$patronActiva = '/^[ \t]*extension[ \t]*=[ \t]*"?(php_)?'.$ext.'(\.dll)?"?[ \t]*\r?$/mi';
if (preg_match($patronActiva, $texto)) {
    echo "La extension $ext ya figura activa en $ini\n";
    exit(0);
}
@copy($ini, $ini.'.bak-gessegujuga');
$patronComentada = '/^[ \t]*;[ \t]*extension[ \t]*=[ \t]*"?(php_)?'.$ext.'(\.dll)?"?[ \t]*(\r?)$/mi';
$nuevo = preg_replace($patronComentada, 'extension='.$ext.'$3', $texto, 1, $n);
if ($n === 0) {
    $nuevo = rtrim($texto)."\r\nextension=".$ext."\r\n";
}
file_put_contents($ini, $nuevo);
echo "Extension $ext activada en $ini\n";
