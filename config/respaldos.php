<?php

return [
    /*
     * Conexión con Google Drive. Los dos códigos los obtiene el proveedor del sistema
     * (HB Tecnología) una sola vez en Google Cloud y se cargan en el .env de cada instalación.
     */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

    // Carpetas de storage/app/private que se respaldan como archivos adjuntos
    'carpetas' => ['adjuntos', 'fotos', 'marca'],

    // Retención en Google Drive: copias diarias de la base y una por mes
    'drive_diarias' => 30,
    'drive_mensuales' => 12,
];
