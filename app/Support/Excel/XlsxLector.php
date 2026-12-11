<?php

namespace App\Support\Excel;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lector mínimo de .xlsx (sin librerías): devuelve las filas de una hoja como texto.
 * Los números de fecha de Excel se devuelven como número; quien lee decide si es fecha (ver fechaDeSerie()).
 */
class XlsxLector
{
    /**
     * @param  string|null  $hoja  nombre de la hoja (si no está, se usa la primera)
     * @return array<int, array<int, string>>
     */
    public static function filas(string $ruta, ?string $hoja = null): array
    {
        $zip = new ZipArchive;
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('El archivo no es un Excel válido (.xlsx).');
        }
        try {
            $libro = self::xml($zip, 'xl/workbook.xml') ?? throw new RuntimeException('El archivo no es un Excel válido (.xlsx).');
            $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
            $destinos = [];
            foreach ($rels?->Relationship ?? [] as $r) {
                $destinos[(string) $r['Id']] = (string) $r['Target'];
            }
            $libro->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $elegida = null;
            $primera = null;
            foreach ($libro->xpath('//m:sheets/m:sheet') as $s) {
                $id = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $primera ??= $destinos[$id] ?? null;
                if ($hoja !== null && mb_strtolower(trim((string) $s['name'])) === mb_strtolower($hoja)) {
                    $elegida = $destinos[$id] ?? null;
                }
            }
            $destino = $elegida ?? $primera ?? 'worksheets/sheet1.xml';
            $destino = str_starts_with($destino, '/') ? ltrim($destino, '/') : 'xl/'.$destino;

            $compartidos = [];
            if ($ss = self::xml($zip, 'xl/sharedStrings.xml')) {
                foreach ($ss->si as $si) {
                    $compartidos[] = self::texto($si);
                }
            }

            $xml = self::xml($zip, $destino) ?? throw new RuntimeException('No se encontró la hoja de datos en el Excel.');
            $filas = [];
            foreach ($xml->sheetData->row as $row) {
                $nf = (int) $row['r'] ?: count($filas) + 1;
                $fila = [];
                $col = 0;
                foreach ($row->c as $c) {
                    if (isset($c['r']) && preg_match('/^([A-Z]+)/', (string) $c['r'], $m)) {
                        $col = self::indice($m[1]);
                    }
                    $t = (string) $c['t'];
                    $v = match ($t) {
                        's' => $compartidos[(int) $c->v] ?? '',
                        'inlineStr' => self::texto($c->is),
                        'b' => ((string) $c->v) === '1' ? 'VERDADERO' : 'FALSO',
                        default => (string) $c->v,
                    };
                    $fila[$col] = $v;
                    $col++;
                }
                if ($fila) {
                    $max = max(array_keys($fila));
                    $filas[$nf] = array_map(fn ($i) => $fila[$i] ?? '', range(0, $max));
                }
            }
            ksort($filas);
            $filas = array_values($filas);
            // Excel y LibreOffice guardan filas vacías con formato al final: se descartan
            while ($filas && implode('', array_map('trim', end($filas))) === '') {
                array_pop($filas);
            }

            return $filas;
        } finally {
            $zip->close();
        }
    }

    /** Número de serie de Excel (ej. 41000) → "2012-04-01", o null si no parece una fecha. */
    public static function fechaDeSerie(string $v): ?string
    {
        if (! is_numeric($v) || (float) $v < 1 || (float) $v > 2958465) {
            return null;
        }

        return gmdate('Y-m-d', (int) round(((float) $v - 25569) * 86400));
    }

    private static function texto(?SimpleXMLElement $nodo): string
    {
        if (! $nodo) {
            return '';
        }
        if (isset($nodo->t)) {
            return (string) $nodo->t;
        }
        $s = '';
        foreach ($nodo->r as $r) { // texto con formato (varias partes)
            $s .= (string) $r->t;
        }

        return $s;
    }

    private static function indice(string $letras): int
    {
        $n = 0;
        foreach (str_split($letras) as $l) {
            $n = $n * 26 + (ord($l) - 64);
        }

        return $n - 1;
    }

    private static function xml(ZipArchive $zip, string $nombre): ?SimpleXMLElement
    {
        $s = $zip->getFromName($nombre);
        if ($s === false) {
            return null;
        }
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string($s, SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($prev);

        return $x ?: null;
    }
}
