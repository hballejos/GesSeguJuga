<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/** Completa una plantilla de Word (.docx) reemplazando marcadores {{NOMBRE}} (cada uno dentro de un mismo texto). */
class Docx
{
    /** @param  array<string, string|null>  $valores  ['NOMBRE' => 'Juan', ...] */
    public static function completar(string $plantilla, string $destino, array $valores): void
    {
        if (! copy($plantilla, $destino)) {
            throw new RuntimeException('No se pudo copiar la plantilla de Word.');
        }
        $zip = new ZipArchive;
        if ($zip->open($destino) !== true) {
            throw new RuntimeException('La plantilla de Word no se pudo abrir.');
        }
        foreach (['word/document.xml', 'word/header1.xml', 'word/footer1.xml'] as $parte) {
            $xml = $zip->getFromName($parte);
            if ($xml === false) {
                continue;
            }
            $xml = preg_replace_callback('/\{\{([A-Z_]+)\}\}/', function ($m) use ($valores) {
                $v = (string) ($valores[$m[1]] ?? '');

                return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            }, $xml);
            $zip->addFromString($parte, $xml);
        }
        $zip->close();
    }
}
