<?php

namespace App\Support\Pdf;

/**
 * Generador de PDF A4 sin librerías, para documentos de texto: títulos, párrafos (justificados,
 * con partes en negrita), tablas y líneas. Letras estándar Helvetica.
 */
class PdfSimple
{
    private const ANCHO = 595.28;
    private const ALTO = 841.89;

    /** @var array<int,string> contenido de cada página */
    private array $paginas = [];
    private float $y;

    public function __construct(private float $margen = 56, private float $margenSup = 60)
    {
        $this->nuevaPagina();
    }

    public function nuevaPagina(): self
    {
        $this->paginas[] = '';
        $this->y = self::ALTO - $this->margenSup;

        return $this;
    }

    public function espacio(float $puntos): self
    {
        $this->y -= $puntos;

        return $this;
    }

    /** Un renglón suelto. $alineacion: izquierda | centro | derecha */
    public function linea(string $texto, float $tamano = 11, bool $negrita = false, string $alineacion = 'izquierda', bool $subrayado = false): self
    {
        $this->asegurar($tamano * 1.4);
        $t = Fuentes::aWinAnsi($texto);
        $ancho = Fuentes::ancho($t, $tamano, $negrita);
        $x = match ($alineacion) {
            'centro' => (self::ANCHO - $ancho) / 2,
            'derecha' => self::ANCHO - $this->margen - $ancho,
            default => $this->margen,
        };
        $this->y -= $tamano;
        $this->escribir($x, $this->y, $t, $tamano, $negrita);
        if ($subrayado) {
            $this->trazo($x, $this->y - 1.5, $x + $ancho, $this->y - 1.5, 0.6);
        }
        $this->y -= $tamano * 0.4;

        return $this;
    }

    /**
     * Párrafo con partes en negrita, justificado.
     *
     * @param  string|array<int, array{0:string,1:bool}>  $partes  texto, o [[texto, negrita], ...]
     */
    public function parrafo(string|array $partes, float $tamano = 11, bool $justificado = true, float $interlineado = 1.45, float $sangria = 0): self
    {
        $partes = is_string($partes) ? [[$partes, false]] : $partes;
        // palabras: cada una puede tener partes con distinto estilo ("LAURA" en negrita + "," normal)
        $palabras = [];
        $pegar = false; // la parte anterior terminó sin espacio: lo que sigue va pegado
        foreach ($partes as [$texto, $negrita]) {
            $t = Fuentes::aWinAnsi($texto);
            if ($t === '') {
                continue;
            }
            $trozos = preg_split('/\s+/', $t);
            foreach ($trozos as $k => $trozo) {
                if ($trozo === '') {
                    $pegar = false;

                    continue;
                }
                if ($k === 0 && $pegar && $palabras) {
                    $palabras[count($palabras) - 1][] = [$trozo, $negrita];
                } else {
                    $palabras[] = [[$trozo, $negrita]];
                }
                $pegar = true;
            }
            $pegar = ! preg_match('/\s$/', $t);
        }
        // juntar en renglones
        $anchoMax = self::ANCHO - 2 * $this->margen;
        $espacio = Fuentes::ancho(' ', $tamano);
        $renglones = [];
        $actual = [];
        $anchoActual = $sangria;
        foreach ($palabras as $piezas) {
            $w = array_sum(array_map(fn ($p) => Fuentes::ancho($p[0], $tamano, $p[1]), $piezas));
            $sep = $actual ? $espacio : 0;
            if ($actual && $anchoActual + $sep + $w > $anchoMax) {
                $renglones[] = $actual;
                $actual = [];
                $anchoActual = 0;
                $sep = 0;
            }
            $actual[] = [$piezas, $w];
            $anchoActual += $sep + $w;
        }
        if ($actual) {
            $renglones[] = $actual;
        }

        foreach ($renglones as $i => $r) {
            $this->asegurar($tamano * $interlineado);
            $this->y -= $tamano;
            $x = $this->margen + ($i === 0 ? $sangria : 0);
            $anchoDisp = $anchoMax - ($i === 0 ? $sangria : 0);
            $total = array_sum(array_column($r, 1));
            $ultimo = $i === count($renglones) - 1;
            $hueco = ($justificado && ! $ultimo && count($r) > 1) ? ($anchoDisp - $total) / (count($r) - 1) : $espacio;
            foreach ($r as [$piezas, $w]) {
                $xp = $x;
                foreach ($piezas as [$t, $n]) {
                    $this->escribir($xp, $this->y, $t, $tamano, $n);
                    $xp += Fuentes::ancho($t, $tamano, $n);
                }
                $x += $w + $hueco;
            }
            $this->y -= $tamano * ($interlineado - 1);
        }

        return $this;
    }

    /**
     * Tabla simple.
     *
     * @param  array<int,string>  $titulos
     * @param  array<int, array<int,string>>  $filas
     * @param  array<int,float>  $anchos  proporciones
     * @param  array<int,string>  $alineaciones  'izquierda'|'derecha'|'centro' por columna
     * @param  array<int,int>  $filasNegrita  índices de filas en negrita (totales)
     */
    public function tabla(array $titulos, array $filas, array $anchos, array $alineaciones = [], array $filasNegrita = [], float $tamano = 9): self
    {
        $anchoTotal = self::ANCHO - 2 * $this->margen;
        $suma = array_sum($anchos);
        $cols = array_map(fn ($a) => $a / $suma * $anchoTotal, $anchos);
        $dibujarFila = function (array $celdas, bool $negrita, bool $encabezado) use ($cols, $alineaciones, $tamano) {
            $lineas = [];
            foreach ($celdas as $i => $c) {
                $lineas[$i] = Fuentes::renglones(Fuentes::aWinAnsi((string) $c), $cols[$i] - 6, $tamano, $negrita);
            }
            $alto = max(array_map('count', $lineas)) * $tamano * 1.25 + 6;
            $this->asegurar($alto);
            $x = $this->margen;
            $yArriba = $this->y;
            if ($encabezado) {
                $this->paginas[array_key_last($this->paginas)] .= sprintf("q 0.93 0.95 0.97 rg %.2F %.2F %.2F %.2F re f Q\n", $x, $yArriba - $alto, array_sum($cols), $alto);
            }
            foreach ($lineas as $i => $ls) {
                $yl = $yArriba - 3 - $tamano;
                foreach ($ls as $l) {
                    $w = Fuentes::ancho($l, $tamano, $negrita);
                    $al = $alineaciones[$i] ?? 'izquierda';
                    $xl = match ($al) {
                        'derecha' => $x + $cols[$i] - 3 - $w,
                        'centro' => $x + ($cols[$i] - $w) / 2,
                        default => $x + 3,
                    };
                    $this->escribir($xl, $yl, $l, $tamano, $negrita);
                    $yl -= $tamano * 1.25;
                }
                $x += $cols[$i];
            }
            // bordes
            $this->paginas[array_key_last($this->paginas)] .= sprintf("q 0.75 G 0.5 w %.2F %.2F %.2F %.2F re S Q\n", $this->margen, $yArriba - $alto, array_sum($cols), $alto);
            $x = $this->margen;
            foreach (array_slice($cols, 0, -1) as $c) {
                $x += $c;
                $this->trazo($x, $yArriba, $x, $yArriba - $alto, 0.5, 0.75);
            }
            $this->y = $yArriba - $alto;
        };
        $dibujarFila($titulos, true, true);
        foreach ($filas as $k => $f) {
            $dibujarFila($f, in_array($k, $filasNegrita, true), false);
        }
        $this->y -= 6;

        return $this;
    }

    /** Línea horizontal para firmar, con texto abajo. */
    public function firma(string $texto, float $x, float $ancho = 200): self
    {
        $this->asegurar(40);
        $this->y -= 30;
        $this->trazo($x, $this->y, $x + $ancho, $this->y, 0.6);
        $t = Fuentes::aWinAnsi($texto);
        $this->escribir($x + ($ancho - Fuentes::ancho($t, 9)) / 2, $this->y - 11, $t, 9, false);
        $this->y -= 14;

        return $this;
    }

    public function pie(string $texto): self
    {
        $t = Fuentes::aWinAnsi($texto);
        foreach (array_keys($this->paginas) as $i) {
            $this->paginas[$i] .= sprintf("BT /F1 7.5 Tf 0.5 g %.2F 28 Td (%s) Tj ET\n", $this->margen, Fuentes::escapar($t));
        }

        return $this;
    }

    public function y(): float
    {
        return $this->y;
    }

    public function guardar(string $ruta, string $titulo = ''): void
    {
        $objetos = [];
        $objetos[1] = '<</Type/Catalog/Pages 2 0 R>>';
        $objetos[3] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>';
        $objetos[4] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>';
        $kids = [];
        $n = 5;
        foreach ($this->paginas as $contenido) {
            $z = gzcompress($contenido);
            $objetos[$n] = '<</Length '.strlen($z)."/Filter/FlateDecode>>\nstream\n".$z."\nendstream";
            $objetos[$n + 1] = sprintf('<</Type/Page/Parent 2 0 R/MediaBox[0 0 %.2F %.2F]/Resources<</Font<</F1 3 0 R/F2 4 0 R>>>>/Contents %d 0 R>>', self::ANCHO, self::ALTO, $n);
            $kids[] = ($n + 1).' 0 R';
            $n += 2;
        }
        $objetos[2] = '<</Type/Pages/Kids['.implode(' ', $kids).']/Count '.count($kids).'>>';
        $objetos[$n] = '<</Title('.Fuentes::escapar(Fuentes::aWinAnsi($titulo)).')/Producer(Gestion de Clubes)/CreationDate(D:'.date('YmdHis').')>>';
        $info = $n;
        ksort($objetos);

        $s = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offs = [];
        foreach ($objetos as $i => $o) {
            $offs[$i] = strlen($s);
            $s .= "{$i} 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($s);
        $s .= "xref\n0 ".($info + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $info; $i++) {
            $s .= sprintf('%010d 00000 n ', $offs[$i])."\n";
        }
        $s .= "trailer\n<</Size ".($info + 1)."/Root 1 0 R/Info {$info} 0 R>>\nstartxref\n{$xref}\n%%EOF\n";
        file_put_contents($ruta, $s);
    }

    private function escribir(float $x, float $y, string $winAnsi, float $tamano, bool $negrita): void
    {
        $this->paginas[array_key_last($this->paginas)] .= sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $negrita ? 'F2' : 'F1', $tamano, $x, $y, Fuentes::escapar($winAnsi));
    }

    private function trazo(float $x1, float $y1, float $x2, float $y2, float $grosor = 0.6, float $gris = 0): void
    {
        $this->paginas[array_key_last($this->paginas)] .= sprintf("q %.2F G %.2F w %.2F %.2F m %.2F %.2F l S Q\n", $gris, $grosor, $x1, $y1, $x2, $y2);
    }

    private function asegurar(float $alto): void
    {
        if ($this->y - $alto < 50) {
            $this->nuevaPagina();
        }
    }
}
