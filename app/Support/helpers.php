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
