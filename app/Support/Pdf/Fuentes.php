<?php

namespace App\Support\Pdf;

/**
 * Medidas de las letras estándar de PDF (Helvetica y Helvetica-Bold, codificación WinAnsi)
 * para cortar renglones y justificar texto sin librerías.
 */
class Fuentes
{
    /** Ancho de cada carácter 32..255 (en milésimas del tamaño de letra) */
    private const ANCHOS = [
        'Helvetica' => [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,761,556,0,222,556,333,1000,556,556,333,1000,667,333,1000,0,611,0,0,222,222,333,333,350,556,1000,333,1000,500,333,944,0,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],
        'Helvetica-Bold' => [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,761,556,0,278,556,500,1000,556,556,333,1000,667,333,1000,0,611,0,0,278,278,500,500,350,556,1000,333,1000,556,333,944,0,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556],
    ];

    /** UTF-8 → Windows-1252 (lo que entienden las letras estándar de PDF). */
    public static function aWinAnsi(string $texto): string
    {
        $texto = strtr($texto, ['“' => '"', '”' => '"', '‘' => "'", '’' => "'", '…' => '...', '–' => '-', '—' => '-', "\t" => ' ']);
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);

        return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $texto) : $r;
    }

    /** Ancho en puntos de un texto ya convertido a WinAnsi. */
    public static function ancho(string $winAnsi, float $tamano, bool $negrita = false): float
    {
        $tabla = self::ANCHOS[$negrita ? 'Helvetica-Bold' : 'Helvetica'];
        $total = 0;
        $n = strlen($winAnsi);
        for ($i = 0; $i < $n; $i++) {
            $c = ord($winAnsi[$i]);
            $total += $c >= 32 ? ($tabla[$c - 32] ?: 500) : 0;
        }

        return $total * $tamano / 1000;
    }

    /**
     * Corta un texto (WinAnsi) en renglones que entren en $anchoMax.
     *
     * @return array<int,string>
     */
    public static function renglones(string $winAnsi, float $anchoMax, float $tamano, bool $negrita = false): array
    {
        $salida = [];
        foreach (preg_split('/\r\n|\r|\n/', $winAnsi) as $parrafo) {
            $linea = '';
            foreach (preg_split('/ +/', trim($parrafo)) as $palabra) {
                $prueba = $linea === '' ? $palabra : $linea.' '.$palabra;
                if ($linea !== '' && self::ancho($prueba, $tamano, $negrita) > $anchoMax) {
                    $salida[] = $linea;
                    $linea = $palabra;
                } else {
                    $linea = $prueba;
                }
                // palabra más larga que el renglón: se corta
                while (self::ancho($linea, $tamano, $negrita) > $anchoMax && strlen($linea) > 1) {
                    $corte = strlen($linea) - 1;
                    while ($corte > 1 && self::ancho(substr($linea, 0, $corte), $tamano, $negrita) > $anchoMax) {
                        $corte--;
                    }
                    $salida[] = substr($linea, 0, $corte);
                    $linea = substr($linea, $corte);
                }
            }
            $salida[] = $linea;
        }

        return $salida;
    }

    /** Escapa un texto WinAnsi para ponerlo entre paréntesis en un PDF. */
    public static function escapar(string $winAnsi): string
    {
        return strtr($winAnsi, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
}
