<?php

namespace App\Support\Respaldo;

use RuntimeException;

/**
 * Cifrado de archivos de respaldo con la clave del club.
 *
 * - AES-256-GCM por bloques de 1 MB (no carga archivos grandes en memoria).
 * - Clave derivada de la contraseña del club con PBKDF2-SHA256 y una sal al azar por archivo.
 * - Cada bloque lleva su número y una marca de "último bloque": un archivo cortado, reordenado
 *   o modificado no se puede descifrar.
 *
 * No depende de Laravel: también la usa instalador/descifrar.php para recuperar copias
 * sin tener el sistema instalado.
 *
 * Formato: "GCLB" | versión (1 byte) | iteraciones (uint32) | sal (16) | prefijo de nonce (4)
 *          y luego bloques: marca (1) | largo (uint32) | datos cifrados | etiqueta GCM (16)
 */
class Cifrado
{
    public const MAGIA = 'GCLB';
    public const VERSION = 1;
    public const ITERACIONES = 300000;
    private const BLOQUE = 1048576;

    public static function cifrarArchivo(string $origen, string $destino, string $clave): void
    {
        self::verificarClave($clave);
        $in = @fopen($origen, 'rb');
        $out = @fopen($destino, 'wb');
        if (! $in || ! $out) {
            throw new RuntimeException('No se pudo abrir el archivo para cifrar.');
        }

        $sal = random_bytes(16);
        $prefijo = random_bytes(4);
        $llave = self::llave($clave, $sal, self::ITERACIONES);
        fwrite($out, self::MAGIA.chr(self::VERSION).pack('N', self::ITERACIONES).$sal.$prefijo);

        $indice = 0;
        $actual = fread($in, self::BLOQUE);
        do {
            $siguiente = feof($in) ? '' : fread($in, self::BLOQUE);
            $final = ($siguiente === '' || $siguiente === false) && feof($in);
            $marca = $final ? "\x01" : "\x00";
            $etiqueta = '';
            $cifrado = openssl_encrypt((string) $actual, 'aes-256-gcm', $llave, OPENSSL_RAW_DATA,
                $prefijo.pack('J', $indice), $etiqueta, $marca.pack('J', $indice), 16);
            if ($cifrado === false) {
                throw new RuntimeException('Fallo el cifrado.');
            }
            fwrite($out, $marca.pack('N', strlen($cifrado)).$cifrado.$etiqueta);
            $indice++;
            $actual = $siguiente;
        } while (! $final);

        fclose($in);
        fclose($out);
    }

    public static function descifrarArchivo(string $origen, string $destino, string $clave): void
    {
        $in = @fopen($origen, 'rb');
        if (! $in) {
            throw new RuntimeException('No se pudo abrir el archivo cifrado.');
        }
        $cab = fread($in, 29);
        if (strlen($cab) !== 29 || substr($cab, 0, 4) !== self::MAGIA) {
            throw new RuntimeException('El archivo no es una copia cifrada de Gestión de Clubes.');
        }
        if (ord($cab[4]) !== self::VERSION) {
            throw new RuntimeException('Versión de copia no soportada.');
        }
        $iter = unpack('N', substr($cab, 5, 4))[1];
        $sal = substr($cab, 9, 16);
        $prefijo = substr($cab, 25, 4);
        $llave = self::llave($clave, $sal, $iter);

        $out = @fopen($destino, 'wb');
        if (! $out) {
            throw new RuntimeException('No se pudo crear el archivo descifrado.');
        }
        $indice = 0;
        $terminado = false;
        while (! $terminado) {
            $marca = fread($in, 1);
            if ($marca === '' || $marca === false) {
                break;
            }
            $largo = unpack('N', self::leer($in, 4))[1];
            $datos = self::leer($in, $largo);
            $etiqueta = self::leer($in, 16);
            $plano = openssl_decrypt($datos, 'aes-256-gcm', $llave, OPENSSL_RAW_DATA,
                $prefijo.pack('J', $indice), $etiqueta, $marca.pack('J', $indice));
            if ($plano === false) {
                fclose($out);
                @unlink($destino);
                throw new RuntimeException($indice === 0
                    ? 'Clave incorrecta, o el archivo está dañado.'
                    : 'El archivo está dañado o fue modificado.');
            }
            fwrite($out, $plano);
            $terminado = $marca === "\x01";
            $indice++;
        }
        fclose($in);
        fclose($out);
        if (! $terminado) {
            @unlink($destino);
            throw new RuntimeException('El archivo está incompleto (se cortó la descarga o la subida).');
        }
    }

    public static function verificarClave(string $clave): void
    {
        if (mb_strlen($clave) < 12) {
            throw new RuntimeException('La clave de cifrado tiene que tener al menos 12 caracteres.');
        }
    }

    private static function llave(string $clave, string $sal, int $iter): string
    {
        return hash_pbkdf2('sha256', $clave, $sal, $iter, 32, true);
    }

    private static function leer($h, int $n): string
    {
        $d = '';
        while (strlen($d) < $n && ! feof($h)) {
            $parte = fread($h, $n - strlen($d));
            if ($parte === false || $parte === '') {
                break;
            }
            $d .= $parte;
        }
        if (strlen($d) !== $n) {
            throw new RuntimeException('El archivo está incompleto (se cortó la descarga o la subida).');
        }

        return $d;
    }
}
