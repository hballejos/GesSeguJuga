<?php

use App\Models\Configuracion;
use Carbon\Carbon;

if (! function_exists('pesos')) {
    /** 12345.6 => "$ 12.345,60" */
    function pesos($monto): string
    {
        return '$ '.number_format((float) $monto, 2, ',', '.');
    }
}

if (! function_exists('fecha')) {
    function fecha($f, string $formato = 'd/m/Y'): string
    {
        if (! $f) {
            return '';
        }

        return ($f instanceof \DateTimeInterface ? Carbon::instance($f) : Carbon::parse($f))->format($formato);
    }
}

if (! function_exists('periodo_texto')) {
    /** "2026-03" => "Marzo 2026" */
    function periodo_texto(?string $periodo): string
    {
        if (! $periodo || ! preg_match('/^(\d{4})-(\d{2})$/', $periodo, $m)) {
            return (string) $periodo;
        }
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

        return ($meses[(int) $m[2]] ?? $m[2]).' '.$m[1];
    }
}

if (! function_exists('cfg')) {
    function cfg(string $clave, ?string $porDefecto = null): ?string
    {
        return Configuracion::valor($clave, $porDefecto);
    }
}

if (! function_exists('wa_numero')) {
    /**
     * Normaliza un celular argentino al formato que pide WhatsApp (549 + área + número).
     * Acepta "0291 15-412-3456", "2914123456", "+54 9 291 412-3456", etc.
     */
    function wa_numero(?string $tel): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $tel);
        if ($d === '' || strlen($d) < 8) {
            return null;
        }
        if (str_starts_with($d, '549')) {
            return $d;
        }
        if (str_starts_with($d, '54')) {
            return '549'.substr($d, 2);
        }
        $d = ltrim($d, '0');
        // Quita el "15" después del código de área (área de 2 a 4 dígitos) si el número quedó largo.
        if (strlen($d) === 12) {
            foreach ([2, 3, 4] as $largoArea) {
                if (substr($d, $largoArea, 2) === '15') {
                    $d = substr($d, 0, $largoArea).substr($d, $largoArea + 2);
                    break;
                }
            }
        }

        return '549'.$d;
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $tel, string $texto): ?string
    {
        $n = wa_numero($tel);

        return $n ? 'https://wa.me/'.$n.'?text='.rawurlencode($texto) : null;
    }
}

if (! function_exists('plantilla')) {
    /** Reemplaza {variables} en los mensajes configurables. */
    function plantilla(string $texto, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $texto = str_replace('{'.$k.'}', (string) $v, $texto);
        }

        return $texto;
    }
}

if (! function_exists('nombre_propio')) {
    /**
     * Criterio único para nombres, apellidos y localidades: "PÉREZ DE LA FUENTE" → "Pérez de la Fuente",
     * "maría josé" → "María José", "o'connor" → "O'Connor", "gómez-pardo" → "Gómez-Pardo".
     */
    function nombre_propio(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        if ($texto === '') {
            return $texto;
        }
        $minusculas = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'da', 'di', 'van', 'von'];
        $palabras = explode(' ', mb_strtolower($texto, 'UTF-8'));
        foreach ($palabras as $i => $p) {
            if ($i > 0 && in_array($p, $minusculas, true)) {
                continue;
            }
            // mayúscula después de inicio, guion o apóstrofo
            $palabras[$i] = preg_replace_callback("/(^|[-'’])(\\p{L})/u", fn ($m) => $m[1].mb_strtoupper($m[2], 'UTF-8'), $p);
        }

        return implode(' ', $palabras);
    }
}

if (! function_exists('numero_a_letras')) {
    /** 15200.5 → "quince mil doscientos con 50/100" (para notas y recibos). */
    function numero_a_letras(float $monto): string
    {
        $entero = (int) floor(round($monto, 2));
        $centavos = (int) round(($monto - $entero) * 100);
        $unidades = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce', 'trece', 'catorce',
            'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro',
            'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
        $decenas = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
        $centenas = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

        $menorMil = function (int $n) use ($unidades, $decenas, $centenas): string {
            if ($n === 100) {
                return 'cien';
            }
            $c = intdiv($n, 100);
            $r = $n % 100;
            $t = $centenas[$c];
            if ($r > 0) {
                $t .= ($t ? ' ' : '').($r < 30 ? $unidades[$r] : $decenas[intdiv($r, 10)].($r % 10 ? ' y '.$unidades[$r % 10] : ''));
            }

            return $t;
        };
        // "uno" delante de "mil"/"millones" pasa a "un"
        $apocope = fn (string $t) => preg_replace(['/veintiuno$/', '/uno$/'], ['veintiún', 'un'], $t);

        if ($entero === 0) {
            $texto = 'cero';
        } else {
            $millones = intdiv($entero, 1000000);
            $miles = intdiv($entero % 1000000, 1000);
            $resto = $entero % 1000;
            $partes = [];
            if ($millones) {
                $partes[] = $millones === 1 ? 'un millón' : $apocope($menorMil($millones)).' millones';
            }
            if ($miles) {
                $partes[] = $miles === 1 ? 'mil' : $apocope($menorMil($miles)).' mil';
            }
            if ($resto) {
                $partes[] = $menorMil($resto);
            }
            $texto = implode(' ', $partes);
        }

        return $texto.' con '.str_pad((string) $centavos, 2, '0', STR_PAD_LEFT).'/100';
    }
}

if (! function_exists('cbu_valido')) {
    /** CBU argentino: 22 números con dos dígitos verificadores (banco+sucursal y cuenta). */
    function cbu_valido(?string $cbu): bool
    {
        $c = preg_replace('/\D/', '', (string) $cbu);
        if (strlen($c) !== 22) {
            return false;
        }
        $dv = function (string $num, array $pesos): int {
            $s = 0;
            foreach (str_split($num) as $i => $d) {
                $s += (int) $d * $pesos[$i % count($pesos)];
            }

            return (10 - $s % 10) % 10;
        };

        return $dv(substr($c, 0, 7), [7, 1, 3, 9]) === (int) $c[7]
            && $dv(substr($c, 8, 13), [3, 9, 7, 1]) === (int) $c[21];
    }
}
