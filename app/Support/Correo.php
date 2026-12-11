<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Correo saliente (SMTP) configurado desde el sistema (Datos del club → Correo).
 * Si no se cargó nada, se usa lo que diga el .env (MAIL_...).
 */
class Correo
{
    public const CLAVES = ['correo_host', 'correo_puerto', 'correo_seguridad', 'correo_usuario', 'correo_clave', 'correo_remitente', 'correo_nombre'];

    /** Aplica la configuración guardada (se llama al arrancar). */
    public static function aplicar(): void
    {
        $host = trim((string) cfg('correo_host', ''));
        if ($host === '') {
            return;
        }
        $clave = '';
        try {
            $clave = cfg('correo_clave') ? Crypt::decryptString(cfg('correo_clave')) : '';
        } catch (\Throwable) {
        }
        $seguridad = cfg('correo_seguridad', 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'scheme' => $seguridad === 'ssl' ? 'smtps' : 'smtp',
                'host' => $host,
                'port' => (int) cfg('correo_puerto', $seguridad === 'ssl' ? '465' : '587'),
                'username' => cfg('correo_usuario') ?: null,
                'password' => $clave ?: null,
                'timeout' => 20,
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
            ],
            'mail.from.address' => cfg('correo_remitente') ?: cfg('correo_usuario') ?: config('mail.from.address'),
            'mail.from.name' => cfg('correo_nombre') ?: Marca::nombreClub(),
        ]);
    }

    /** ¿Hay forma de mandar correos? (configurado en el sistema o en el .env con un servidor real) */
    public static function configurado(): bool
    {
        return trim((string) cfg('correo_host', '')) !== ''
            || ! in_array(config('mail.default'), ['log', 'array', null], true);
    }
}
