<?php

namespace App\Support\Pdf;

use RuntimeException;

/**
 * Escribe texto sobre un PDF existente (un formulario oficial) sin librerías:
 * agrega al final del archivo una actualización con una capa de texto por página.
 * El PDF original no se modifica. Funciona con PDF de tabla de índice clásica (xref), como las plantillas del sistema.
 * Coordenadas en puntos, desde abajo a la izquierda (como en el PDF).
 */
class EscribirSobrePdf
{
    private string $pdf;

    /** @var array<int, string> contenido a agregar por página (índice 0 = primera) */
    private array $capas = [];

    public function __construct(string $rutaPlantilla)
    {
        $this->pdf = (string) file_get_contents($rutaPlantilla);
        if (! str_starts_with($this->pdf, '%PDF')) {
            throw new RuntimeException('La plantilla no es un PDF.');
        }
    }

    /** Texto de un renglón. $alineacion: izquierda | centro | derecha (respecto de $x..$x+$ancho) */
    public function texto(int $pagina, float $x, float $y, string $texto, float $tamano = 9, bool $negrita = false, string $alineacion = 'izquierda', float $ancho = 0): self
    {
        $t = Fuentes::aWinAnsi($texto);
        if ($t === '') {
            return $this;
        }
        if ($alineacion !== 'izquierda' && $ancho > 0) {
            $w = Fuentes::ancho($t, $tamano, $negrita);
            $x += $alineacion === 'centro' ? ($ancho - $w) / 2 : $ancho - $w;
        }
        $this->capas[$pagina] = ($this->capas[$pagina] ?? '')
            .sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $negrita ? 'FHB2' : 'FHB1', $tamano, $x, $y, Fuentes::escapar($t));

        return $this;
    }

    /**
     * Texto dentro de un recuadro [x1, y1, x2, y2]: una línea centrada en altura o varias líneas.
     * Si no entra, achica la letra hasta $minimo.
     */
    public function enRecuadro(int $pagina, array $r, ?string $texto, float $tamano = 9, bool $multilinea = false, float $minimo = 6): self
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $this;
        }
        [$x1, $y1, $x2, $y2] = $r;
        $anchoUtil = $x2 - $x1 - 4;
        $alto = $y2 - $y1;
        $t = Fuentes::aWinAnsi($texto);

        if (! $multilinea) {
            while ($tamano > $minimo && Fuentes::ancho($t, $tamano) > $anchoUtil) {
                $tamano -= 0.5;
            }

            return $this->texto($pagina, $x1 + 2, $y1 + ($alto - $tamano * 0.7) / 2, $texto, $tamano);
        }

        do {
            $lineas = Fuentes::renglones($t, $anchoUtil, $tamano);
            $interlineado = $tamano * 1.15;
            $entra = count($lineas) * $interlineado <= $alto - 2;
            if (! $entra) {
                $tamano -= 0.5;
            }
        } while (! $entra && $tamano >= $minimo);
        $y = $y2 - 2 - $tamano * 0.85;
        foreach ($lineas as $l) {
            if ($y < $y1) {
                break;
            }
            $this->capas[$pagina] = ($this->capas[$pagina] ?? '')
                .sprintf("BT /FHB1 %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $tamano, $x1 + 2, $y, Fuentes::escapar($l));
            $y -= $tamano * 1.15;
        }

        return $this;
    }

    /** Un carácter por casillero (CUIT, DNI): reparte el ancho del recuadro en $casilleros partes. */
    public function casilleros(int $pagina, array $r, ?string $texto, int $casilleros, float $tamano = 10): self
    {
        $texto = (string) $texto;
        if ($texto === '' || $casilleros < 1) {
            return $this;
        }
        [$x1, $y1, $x2, $y2] = $r;
        $celda = ($x2 - $x1) / $casilleros;
        foreach (mb_str_split(mb_substr($texto, 0, $casilleros)) as $i => $c) {
            $this->texto($pagina, $x1 + $i * $celda, $y1 + ($y2 - $y1 - $tamano * 0.7) / 2, $c, $tamano, false, 'centro', $celda);
        }

        return $this;
    }

    /** Marca una casilla con una X. */
    public function marcar(int $pagina, array $r): self
    {
        [$x1, $y1, $x2, $y2] = $r;
        $m = 1.2;
        $this->capas[$pagina] = ($this->capas[$pagina] ?? '')
            .sprintf("q 0 G 1.1 w %.2F %.2F m %.2F %.2F l S %.2F %.2F m %.2F %.2F l S Q\n", $x1 + $m, $y1 + $m, $x2 - $m, $y2 - $m, $x1 + $m, $y2 - $m, $x2 - $m, $y1 + $m);

        return $this;
    }

    public function guardar(string $destino): void
    {
        file_put_contents($destino, $this->armar());
    }

    // ---------- Armado de la actualización ----------

    private function armar(): string
    {
        if (! preg_match_all('/startxref\s+(\d+)\s+%%EOF/', $this->pdf, $m)) {
            throw new RuntimeException('El PDF no tiene índice (startxref).');
        }
        $prev = (int) end($m[1]);
        $trailer = $this->ultimoTrailer();
        $raiz = $this->ref($trailer, 'Root') ?? throw new RuntimeException('El PDF no tiene /Root.');
        $tamano = (int) ($this->valor($trailer, 'Size') ?? 0);
        $paginas = $this->paginas($this->ref($this->objeto($raiz), 'Pages'));

        $siguiente = $tamano;
        $nuevos = []; // número => cuerpo del objeto (sin "N 0 obj")
        $f1 = $siguiente++;
        $f2 = $siguiente++;
        $nuevos[$f1] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>';
        $nuevos[$f2] = '<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>';

        foreach ($this->capas as $i => $capa) {
            $pagObj = $paginas[$i] ?? null;
            if ($pagObj === null) {
                continue;
            }
            $q = $siguiente++;
            $c = $siguiente++;
            $nuevos[$q] = $this->stream("q\n");
            $nuevos[$c] = $this->stream("Q\nq 0 g\n".$capa."Q\n");

            $dic = $this->diccionario($this->objeto($pagObj));
            // Contenidos: [q, ...originales..., capa]
            if (preg_match('/\/Contents\s*\[([^\]]*)\]/', $dic, $mc)) {
                $dic = str_replace($mc[0], "/Contents[{$q} 0 R ".trim($mc[1])." {$c} 0 R]", $dic);
            } elseif (preg_match('/\/Contents\s*(\d+\s+\d+\s+R)/', $dic, $mc)) {
                $dic = str_replace($mc[0], "/Contents[{$q} 0 R {$mc[1]} {$c} 0 R]", $dic);
            } else {
                $dic = substr($dic, 0, -2)."/Contents[{$c} 0 R]>>";
            }
            // Fuentes en los recursos
            $dic = $this->agregarFuentes($dic, $f1, $f2, $nuevos, $siguiente);
            // Sin campos de formulario (que tapan el texto o traen datos viejos)
            $dic = preg_replace('/\/Annots\s*(\[[^\]]*\]|\d+\s+\d+\s+R)/', '', $dic);
            $nuevos[$pagObj] = $dic;
        }

        // Escribir la actualización
        $salida = $this->pdf;
        if (! str_ends_with($salida, "\n")) {
            $salida .= "\n";
        }
        $desplazamientos = [];
        ksort($nuevos);
        foreach ($nuevos as $n => $cuerpo) {
            $desplazamientos[$n] = strlen($salida);
            $salida .= "{$n} 0 obj\n{$cuerpo}\nendobj\n";
        }
        $xref = strlen($salida);
        $salida .= "xref\n";
        foreach ($desplazamientos as $n => $off) {
            $salida .= "{$n} 1\n".sprintf('%010d 00000 n ', $off)."\n";
        }
        $info = $this->ref($trailer, 'Info');
        $id = preg_match('/\/ID\s*(\[[^\]]*\])/', $trailer, $mi) ? $mi[1] : '';
        $salida .= 'trailer'."\n".'<</Size '.max($siguiente, $tamano)." /Root {$raiz} 0 R".($info ? " /Info {$info} 0 R" : '').($id ? " /ID {$id}" : '')." /Prev {$prev}>>\n"
            ."startxref\n{$xref}\n%%EOF\n";

        return $salida;
    }

    private function stream(string $contenido): string
    {
        $z = gzcompress($contenido);

        return '<</Length '.strlen($z)."/Filter/FlateDecode>>\nstream\n".$z."\nendstream";
    }

    /** Agrega /FHB1 y /FHB2 al diccionario de fuentes de la página (en línea o en otro objeto). */
    private function agregarFuentes(string $dic, int $f1, int $f2, array &$nuevos, int &$siguiente): string
    {
        $fuentes = "/FHB1 {$f1} 0 R /FHB2 {$f2} 0 R ";
        if (preg_match('/\/Resources\s*(\d+)\s+\d+\s+R/', $dic, $m)) {
            // Recursos en otro objeto: se reescribe ese objeto
            $n = (int) $m[1];
            $nuevos[$n] = $this->conFuentes($this->diccionario($this->objeto($n)), $fuentes, $nuevos);

            return $dic;
        }
        if (str_contains($dic, '/Resources')) {
            $pos = strpos($dic, '/Resources');
            $inicio = strpos($dic, '<<', $pos);
            $fin = $this->cierreDiccionario($dic, $inicio);
            $recursos = substr($dic, $inicio, $fin - $inicio);

            return substr($dic, 0, $inicio).$this->conFuentes($recursos, $fuentes, $nuevos).substr($dic, $fin);
        }

        return substr($dic, 0, -2)."/Resources<</Font<<{$fuentes}>>>>>>";
    }

    private function conFuentes(string $recursos, string $fuentes, array &$nuevos): string
    {
        if (preg_match('/\/Font\s*<</', $recursos, $m, PREG_OFFSET_CAPTURE)) {
            $p = $m[0][1] + strlen($m[0][0]);

            return substr($recursos, 0, $p).$fuentes.substr($recursos, $p);
        }
        if (preg_match('/\/Font\s*(\d+)\s+\d+\s+R/', $recursos, $m)) {
            $n = (int) $m[1];
            $d = $this->diccionario($this->objeto($n));
            $nuevos[$n] = '<<'.$fuentes.substr($d, 2);

            return $recursos;
        }

        return substr($recursos, 0, -2)."/Font<<{$fuentes}>>>>";
    }

    /** Lista de objetos página en orden (recorre el árbol /Pages). */
    private function paginas(?int $nodo, int $prof = 0): array
    {
        if ($nodo === null || $prof > 10) {
            return [];
        }
        $d = $this->diccionario($this->objeto($nodo));
        if (preg_match('/\/Type\s*\/Page\b(?!s)/', $d)) {
            return [$nodo];
        }
        $lista = [];
        if (preg_match('/\/Kids\s*\[([^\]]*)\]/', $d, $m) && preg_match_all('/(\d+)\s+\d+\s+R/', $m[1], $k)) {
            foreach ($k[1] as $hijo) {
                $lista = array_merge($lista, $this->paginas((int) $hijo, $prof + 1));
            }
        }

        return $lista;
    }

    /** Texto del objeto N (la última versión que aparece en el archivo). */
    private function objeto(int $n): string
    {
        if (! preg_match_all('/(?<![0-9])'.$n.'\s+0\s+obj\b/', $this->pdf, $m, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("No se encontró el objeto {$n} del PDF (¿índice comprimido?).");
        }
        $ini = end($m[0])[1] + strlen(end($m[0])[0]);
        $fin = strpos($this->pdf, 'endobj', $ini);

        return trim(substr($this->pdf, $ini, $fin - $ini));
    }

    /** Solo el diccionario << ... >> del principio de un objeto (sin stream). */
    private function diccionario(string $obj): string
    {
        $ini = strpos($obj, '<<');
        if ($ini === false) {
            throw new RuntimeException('Objeto del PDF sin diccionario.');
        }

        return substr($obj, $ini, $this->cierreDiccionario($obj, $ini) - $ini);
    }

    /** Posición siguiente al ">>" que cierra el "<<" en $ini (respeta anidados y textos). */
    private function cierreDiccionario(string $s, int $ini): int
    {
        $nivel = 0;
        $n = strlen($s);
        for ($i = $ini; $i < $n; $i++) {
            $c = $s[$i];
            if ($c === '(') { // texto: saltear hasta el cierre
                $prof = 1;
                for ($i++; $i < $n && $prof > 0; $i++) {
                    if ($s[$i] === '\\') {
                        $i++;
                    } elseif ($s[$i] === '(') {
                        $prof++;
                    } elseif ($s[$i] === ')') {
                        $prof--;
                    }
                }
                $i--;
            } elseif ($c === '<' && ($s[$i + 1] ?? '') === '<') {
                $nivel++;
                $i++;
            } elseif ($c === '>' && ($s[$i + 1] ?? '') === '>') {
                $nivel--;
                $i++;
                if ($nivel === 0) {
                    return $i + 1;
                }
            }
        }
        throw new RuntimeException('Diccionario del PDF sin cerrar.');
    }

    private function ultimoTrailer(): string
    {
        $p = strrpos($this->pdf, 'trailer');
        if ($p === false) {
            throw new RuntimeException('El PDF no tiene trailer clásico.');
        }

        return $this->diccionario(substr($this->pdf, $p));
    }

    private function ref(string $dic, string $clave): ?int
    {
        return preg_match('/\/'.$clave.'\s+(\d+)\s+\d+\s+R/', $dic, $m) ? (int) $m[1] : null;
    }

    private function valor(string $dic, string $clave): ?string
    {
        return preg_match('/\/'.$clave.'\s+(\d+)/', $dic, $m) ? $m[1] : null;
    }
}
