<?php

namespace App\Support\Excel;

use RuntimeException;
use ZipArchive;

/**
 * Escritor mínimo de .xlsx (sin librerías): hojas con estilos simples, anchos, encabezado fijo,
 * listas desplegables (validación de datos) y nombres definidos.
 *
 * Estilos disponibles (índice en styles.xml):
 *   0 normal · 1 encabezado · 2 ejemplo (gris, cursiva) · 3 texto (@) · 4 fecha dd/mm/aaaa
 *   5 título grande · 6 negrita · 7 ejemplo-fecha · 8 ejemplo-texto
 */
class XlsxEscritor
{
    public const NORMAL = 0, ENCABEZADO = 1, EJEMPLO = 2, TEXTO = 3, FECHA = 4, TITULO = 5, NEGRITA = 6, EJEMPLO_FECHA = 7, EJEMPLO_TEXTO = 8;

    private array $hojas = [];
    private array $nombres = [];

    public function __construct(private string $colorEncabezado = '1F4E79', private string $colorTextoEncabezado = 'FFFFFF') {}

    /**
     * @param  array<int, array<int, string|int|float|null|array{0:mixed,1:int}>>  $filas  cada celda: valor o [valor, estilo]
     * @param  array{anchos?:array<int,float>, fijarFila?:bool, listas?:array<int,array{rango:string,formula:string,mensaje?:string}>, estilosColumna?:array<int,int>, filasVacias?:int}  $opciones
     */
    public function hoja(string $nombre, array $filas, array $opciones = []): self
    {
        $this->hojas[] = compact('nombre', 'filas', 'opciones');

        return $this;
    }

    /** Nombre definido (para usar en listas): ej. ("Actividades", "Listas!$C$2:$C$40") */
    public function nombre(string $nombre, string $referencia): self
    {
        $this->nombres[$nombre] = $referencia;

        return $this;
    }

    public function guardar(string $ruta): void
    {
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el Excel.');
        }
        $n = count($this->hojas);
        $tipos = '';
        $rels = '';
        $hojasXml = '';
        foreach ($this->hojas as $i => $h) {
            $k = $i + 1;
            $tipos .= '<Override PartName="/xl/worksheets/sheet'.$k.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $rels .= '<Relationship Id="rId'.$k.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$k.'.xml"/>';
            $hojasXml .= '<sheet name="'.self::x($h['nombre']).'" sheetId="'.$k.'" r:id="rId'.$k.'"/>';
            $zip->addFromString('xl/worksheets/sheet'.$k.'.xml', $this->hojaXml($h['filas'], $h['opciones']));
        }
        $nombresXml = '';
        foreach ($this->nombres as $nom => $ref) {
            $nombresXml .= '<definedName name="'.self::x($nom).'">'.self::x($ref).'</definedName>';
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$tipos.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView activeTab="0"/></bookViews>'
            .'<sheets>'.$hojasXml.'</sheets>'
            .($nombresXml ? '<definedNames>'.$nombresXml.'</definedNames>' : '')
            .'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels
            .'<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/styles.xml', $this->estilos());
        $zip->close();
    }

    private function hojaXml(array $filas, array $o): string
    {
        $cols = '';
        foreach (($o['anchos'] ?? []) as $i => $ancho) {
            $estilo = $o['estilosColumna'][$i] ?? null;
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$ancho.'" customWidth="1"'.($estilo ? ' style="'.$estilo.'"' : '').'/>';
        }
        $datos = '';
        foreach ($filas as $r => $fila) {
            $nf = $r + 1;
            $celdas = '';
            foreach ($fila as $c => $celda) {
                [$valor, $estilo] = is_array($celda) ? [$celda[0], $celda[1] ?? 0] : [$celda, $o['estilosColumna'][$c] ?? 0];
                $ref = self::columna($c).$nf;
                $s = $estilo ? ' s="'.$estilo.'"' : '';
                if ($valor === null || $valor === '') {
                    $celdas .= $estilo ? '<c r="'.$ref.'"'.$s.'/>' : '';
                } elseif ((is_int($valor) || is_float($valor)) && $estilo !== self::TEXTO && $estilo !== self::EJEMPLO_TEXTO) {
                    $celdas .= '<c r="'.$ref.'"'.$s.'><v>'.$valor.'</v></c>';
                } else {
                    $celdas .= '<c r="'.$ref.'"'.$s.' t="inlineStr"><is><t xml:space="preserve">'.self::x((string) $valor).'</t></is></c>';
                }
            }
            $alto = $r === 0 && ($o['fijarFila'] ?? false) ? ' ht="30" customHeight="1"' : '';
            $datos .= '<row r="'.$nf.'"'.$alto.'>'.$celdas.'</row>';
        }
        $vista = ($o['fijarFila'] ?? false)
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';
        $listas = '';
        foreach (($o['listas'] ?? []) as $l) {
            $listas .= '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorStyle="stop"'
                .' errorTitle="Valor no válido" error="'.self::x($l['mensaje'] ?? 'Elegí un valor de la lista.').'" sqref="'.$l['rango'].'">'
                .'<formula1>'.self::x($l['formula']).'</formula1></dataValidation>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .$vista.'<sheetFormatPr defaultRowHeight="15"/>'
            .($cols ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>'.$datos.'</sheetData>'
            .($listas ? '<dataValidations count="'.count($o['listas']).'">'.$listas.'</dataValidations>' : '')
            .'<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function estilos(): string
    {
        $c = strtoupper(ltrim($this->colorEncabezado, '#'));
        $t = strtoupper(ltrim($this->colorTextoEncabezado, '#'));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF'.$t.'"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="11"/><color rgb="FF7B8794"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF'.$c.'"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF'.$c.'"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFC9D1DA"/></left><right style="thin"><color rgb="FFC9D1DA"/></right><top style="thin"><color rgb="FFC9D1DA"/></top><bottom style="thin"><color rgb="FFC9D1DA"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>'
            .'<xf numFmtId="49" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /** 0 → A, 25 → Z, 26 → AA */
    public static function columna(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    /** Fecha (Y-m-d) → número de serie de Excel */
    public static function serie(string $fecha): int
    {
        return (int) ((strtotime($fecha.' 00:00:00 UTC') - strtotime('1899-12-30 00:00:00 UTC')) / 86400);
    }

    private static function x(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
