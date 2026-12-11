<?php

namespace App\Support\Respaldo;

use PDO;
use RuntimeException;

/**
 * Volcado completo de una base MySQL/MariaDB a un archivo .sql.gz, en PHP puro
 * (no necesita mysqldump, que no está en todas las PC ni en todos los hostings).
 * El archivo se restaura con phpMyAdmin (Importar) o con: gunzip < archivo.sql.gz | mysql -u USUARIO -p BASE
 */
class VolcadoSql
{
    public const FIN = '-- Volcado completo';

    /** Tablas de las que se guarda solo la estructura (datos temporales). */
    private const SOLO_ESTRUCTURA = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    private const FILAS_POR_INSERT = 200;

    public function __construct(private PDO $pdo, private string $base)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** Crea la conexión con los datos de config/database.php de Laravel (u otros equivalentes). */
    public static function desdeConfig(array $c): self
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $c['host'] ?? '127.0.0.1', $c['port'] ?? 3306, $c['database']);
        $pdo = new PDO($dsn, $c['username'] ?? '', $c['password'] ?? '', [
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false, // lee las filas de a poco
        ]);

        return new self($pdo, $c['database']);
    }

    /** @return array{tablas:int, filas:int} */
    public function volcar(string $destinoGz): array
    {
        $gz = gzopen($destinoGz, 'wb6');
        if (! $gz) {
            throw new RuntimeException('No se pudo crear el archivo de la copia.');
        }
        $w = fn (string $s) => gzwrite($gz, $s);

        $w("-- Gestión de Clubes – copia de la base `{$this->base}`\n");
        $w('-- Fecha: '.date('Y-m-d H:i:s')."\n\n");
        $w("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET time_zone='+00:00';\n\n");

        // Para que las fechas y horas se lean y se restauren tal cual
        $this->pdo->exec("SET time_zone='+00:00'");

        $tablas = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
        $totalFilas = 0;
        foreach ($tablas as [$tabla]) {
            $crear = $this->pdo->query('SHOW CREATE TABLE '.$this->id($tabla))->fetch(PDO::FETCH_NUM)[1];
            $w("-- Tabla {$tabla}\nDROP TABLE IF EXISTS ".$this->id($tabla).";\n{$crear};\n\n");
            if (in_array($tabla, self::SOLO_ESTRUCTURA, true)) {
                continue;
            }

            $st = $this->pdo->query('SELECT * FROM '.$this->id($tabla));
            $lote = [];
            $columnas = null;
            while ($fila = $st->fetch(PDO::FETCH_ASSOC)) {
                $columnas ??= '('.implode(',', array_map(fn ($c) => $this->id($c), array_keys($fila))).')';
                $lote[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $this->valor($v), $fila)).')';
                if (count($lote) >= self::FILAS_POR_INSERT) {
                    $w('INSERT INTO '.$this->id($tabla)." {$columnas} VALUES\n".implode(",\n", $lote).";\n");
                    $totalFilas += count($lote);
                    $lote = [];
                }
            }
            $st->closeCursor();
            if ($lote) {
                $w('INSERT INTO '.$this->id($tabla)." {$columnas} VALUES\n".implode(",\n", $lote).";\n");
                $totalFilas += count($lote);
            }
            $w("\n");
        }

        $w("SET FOREIGN_KEY_CHECKS=1;\n".self::FIN."\n");
        gzclose($gz);

        return ['tablas' => count($tablas), 'filas' => $totalFilas];
    }

    private function id(string $nombre): string
    {
        return '`'.str_replace('`', '``', $nombre).'`';
    }

    private function valor($v): string
    {
        if (is_int($v) || is_float($v)) {
            return (string) $v;
        }
        // Texto (incluye números como texto, fechas y datos binarios): escapado por el propio servidor
        $q = $this->pdo->quote((string) $v);
        if ($q === false) {
            return "X'".bin2hex((string) $v)."'";
        }

        return $q;
    }
}
