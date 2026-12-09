<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/** Sirve el logo del club (público: aparece en el ingreso y en los recibos que se mandan por WhatsApp). */
class MarcaController extends Controller
{
    public function logo()
    {
        $ruta = cfg('logo_club');
        $disco = Storage::disk('local');
        abort_unless($ruta && $disco->exists($ruta), 404);

        return response()->file($disco->path($ruta), [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
