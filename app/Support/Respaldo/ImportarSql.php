<?php

namespace App\Support\Respaldo;

use PDO;
use RuntimeException;

/**
 * Restaura un .sql.gz hecho por VolcadoSql (o por mysqldump) sentencia por sentencia,
 * leyendo el archivo de a partes. Respeta comillas, escapes y comentarios.
 */
class ImportarSql
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public static function desdeConfig(array $c): self
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $c['host'] ?? '127.0.0.1', $c['port'] ?? 3306, $c['database']);

        return new self(new PDO($dsn, $c['username'] ?? '', $c['password'] ?? ''));
    }

    /** Revisa que el archivo esté completo (termina con la marca del volcado). */
    public static function verificar(string $gz): void
    {
        $h = @gzopen($gz, 'rb');
        if (! $h) {
            throw new RuntimeException('El archivo no es una copia válida (.sql.gz).');
        }
        $inicio = (string) gzread($h, 300);
        $fin = $inicio;
        while (! gzeof($h)) {
            $fin = substr($fin.gzread($h, 65536), -300);
        }
        gzclose($h);
        if (! str_contains($inicio, 'CREATE TABLE') && ! str_contains($inicio, '--')) {
            throw new RuntimeException('El archivo no parece una copia de la base.');
        }
        if (! str_contains($fin, VolcadoSql::FIN) && ! str_contains($fin, 'Dump completed')) {
            throw new RuntimeException('La copia está incompleta (no termina con la marca de volcado completo). No se restauró nada.');
        }
    }

    /** Borra todas las tablas de la base (antes de restaurar, para no dejar tablas más nuevas que la copia). */
    public function vaciar(): void
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as $t) {
            $this->pdo->exec('DROP TABLE IF EXISTS `'.str_replace('`', '``', $t[0]).'`');
        }
        foreach ($this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_NUM) as $t) {
            $this->pdo->exec('DROP VIEW IF EXISTS `'.str_replace('`', '``', $t[0]).'`');
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    /** @return int cantidad de sentencias ejecutadas */
    public function importar(string $gz): int
    {
        $h = gzopen($gz, 'rb');
        $n = 0;
        $sent = '';
        $q = null;          // comilla abierta: ' " `
        $comentario = false; // dentro de un comentario "-- ..." hasta fin de línea
        $anterior = "\n";
        $escape = false;     // el carácter anterior fue una barra dentro de comillas

        while (! gzeof($h)) {
            $bloque = gzread($h, 262144);
            $largo = strlen($bloque);
            $desde = 0; // inicio del tramo pendiente de copiar a $sent
            for ($i = 0; $i < $largo; $i++) {
                $c = $bloque[$i];
                if ($comentario) {
                    if ($c === "\n") {
                        $comentario = false;
                        $desde = $i + 1;
                    }
                    $anterior = $c;

                    continue;
                }
                if ($q !== null) {
                    if ($escape) {
                        $escape = false;
                        $anterior = '';

                        continue;
                    }
                    if ($c === '\\' && $q !== '`') {
                        $escape = true;

                        continue;
                    }
                    if ($c === $q) {
                        $q = null;
                    }
                    $anterior = $c;

                    continue;
                }
                if ($c === "'" || $c === '"' || $c === '`') {
                    $q = $c;
                } elseif ($c === '-' && ($anterior === "\n" || $anterior === "\r") && trim($sent.substr($bloque, $desde, $i - $desde)) === '' && ($bloque[$i + 1] ?? '-') === '-') {
                    $sent = '';
                    $comentario = true;
                } elseif ($c === ';') {
                    $sql = trim($sent.substr($bloque, $desde, $i - $desde));
                    $sent = '';
                    $desde = $i + 1;
                    if ($sql !== '') {
                        $this->pdo->exec($sql);
                        $n++;
                    }
                }
                $anterior = $c;
            }
            if (! $comentario && $desde < $largo) {
                $sent .= substr($bloque, $desde);
            }
        }
        gzclose($h);
        if (trim($sent) !== '') {
            $this->pdo->exec(trim($sent));
            $n++;
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');

        return $n;
    }
}
