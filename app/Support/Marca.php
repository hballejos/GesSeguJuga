<?php

namespace App\Support;

/**
 * Identidad visual: el nombre del sistema (fijo) y la del club (configurable desde Datos del club).
 */
class Marca
{
    public const SISTEMA = 'Gestión de Clubes';

    /** Versión del sistema (la misma que figura en los manuales) */
    public const VERSION = '1.0';

    public const VERSION_FECHA = '17/12/2026';

    public const SUBTITULO = 'Gestión de Jugadores y Cuotas Deportivas';

    /** Paletas listas para elegir: color principal (botones, links) y color del menú lateral. */
    public const PALETAS = [
        'azul' => ['nombre' => 'Azul', 'primario' => '#1f5fbf', 'lateral' => '#13294b'],
        'celeste' => ['nombre' => 'Celeste', 'primario' => '#0b7fc0', 'lateral' => '#0f3550'],
        'verde' => ['nombre' => 'Verde', 'primario' => '#1e7d3c', 'lateral' => '#153b25'],
        'rojo' => ['nombre' => 'Rojo', 'primario' => '#c0262d', 'lateral' => '#3b1416'],
        'bordo' => ['nombre' => 'Bordó', 'primario' => '#8c1c3a', 'lateral' => '#2e0f19'],
        'naranja' => ['nombre' => 'Naranja', 'primario' => '#c75c0a', 'lateral' => '#3a2312'],
        'violeta' => ['nombre' => 'Violeta', 'primario' => '#6b3fb5', 'lateral' => '#2a1a45'],
        'negro' => ['nombre' => 'Negro y gris', 'primario' => '#3d4853', 'lateral' => '#111418'],
    ];

    /** Colores en uso (paleta elegida o colores propios). */
    public static function colores(): array
    {
        $clave = cfg('paleta', 'azul');
        if ($clave === 'propia') {
            $primario = self::hex(cfg('color_primario')) ?? self::PALETAS['azul']['primario'];
            $lateral = self::hex(cfg('color_lateral')) ?? self::PALETAS['azul']['lateral'];
        } else {
            $p = self::PALETAS[$clave] ?? self::PALETAS['azul'];
            $primario = $p['primario'];
            $lateral = $p['lateral'];
        }

        // Para textos y enlaces sobre fondo blanco: si el color es muy claro, se oscurece para que se lea
        $enlace = self::luminancia($primario) > 0.3 ? self::mezclar($primario, '#000000', 0.55) : $primario;
        $lateralClaro = self::luminancia($lateral) > 0.55;

        return [
            'primario' => $primario,
            'enlace' => $enlace,
            'primario_osc' => self::mezclar($primario, '#000000', 0.22),
            'primario_texto' => self::luminancia($primario) > 0.55 ? '#1f2933' : '#ffffff',
            'lateral' => $lateral,
            'lateral_acento' => self::mezclar($primario, '#ffffff', 0.45),
            'lateral_texto' => $lateralClaro ? '#1f2933' : '#dce3ec',
            'lateral_enlace' => $lateralClaro ? $enlace : self::mezclar($primario, '#ffffff', 0.45),
        ];
    }

    /** Variables CSS para el <style> de cada pantalla. */
    public static function css(): string
    {
        $c = self::colores();

        return ':root{--primario:'.$c['primario'].';--primario-osc:'.$c['primario_osc'].';--primario-texto:'.$c['primario_texto']
            .';--enlace:'.$c['enlace'].';--lateral:'.$c['lateral'].';--lateral-acento:'.$c['lateral_acento']
            .';--lateral-texto:'.$c['lateral_texto'].';--lateral-enlace:'.$c['lateral_enlace'].'}';
    }

    public static function nombreClub(): string
    {
        return cfg('nombre_club', 'Club') ?: 'Club';
    }

    public static function subtitulo(): string
    {
        return cfg('subtitulo', self::SUBTITULO) ?: self::SUBTITULO;
    }

    /** URL pública del logo del club, o null si no cargó uno. */
    public static function logoClub(): ?string
    {
        if (! cfg('logo_club')) {
            return null;
        }

        return route('marca.logo', ['v' => cfg('logo_version', '1')]);
    }

    public static function logoSistema(): string
    {
        return asset('img/logo-hb.png');
    }

    // ---------- auxiliares de color ----------
    public static function hex(?string $c): ?string
    {
        $c = trim((string) $c);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : null;
    }

    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    public static function mezclar(string $a, string $b, float $t): string
    {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);

        return sprintf('#%02x%02x%02x', round($r1 + ($r2 - $r1) * $t), round($g1 + ($g2 - $g1) * $t), round($b1 + ($b2 - $b1) * $t));
    }

    public static function luminancia(string $hex): float
    {
        [$r, $g, $b] = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
