<?php

return [
    /*
     * Conexión con Google Drive (la aplicación de HB Tecnología, una sola para todos los clubes).
     * Se crea una vez en Google Cloud como cliente OAuth de tipo "TVs y dispositivos de entrada limitada"
     * (ver LEEME, sección 9) y se pegan acá los dos datos, así todas las instalaciones la traen lista.
     * En ese tipo de cliente el "secreto" no es secreto (Google lo trata como app instalada).
     * Se pueden reemplazar en el .env (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) o, por club,
     * desde la pantalla de Copias de seguridad ("Usar una aplicación de Google propia").
     */
    'google' => [
        // HB: pegar entre las comillas el ID y el secreto del cliente "TVs y dispositivos"
        'client_id' => env('GOOGLE_CLIENT_ID') ?: '',
        'client_secret' => env('GOOGLE_CLIENT_SECRET') ?: '',
    ],

    // Carpetas de storage/app/private que se respaldan como archivos adjuntos
    'carpetas' => ['adjuntos', 'fotos', 'marca'],

    // Retención en Google Drive: copias diarias de la base y una por mes
    'drive_diarias' => 30,
    'drive_mensuales' => 12,
];
