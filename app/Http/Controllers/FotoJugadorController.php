<?php

namespace App\Http\Controllers;

use App\Models\Jugador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Foto del jugador: subirla (archivo o cámara), verla y quitarla. Se guarda fuera de la carpeta pública. */
class FotoJugadorController extends Controller
{
    private const LADO_MAXIMO = 800; // px: suficiente para la ficha y liviana para el servidor

    public function guardar(Request $request, Jugador $jugador)
    {
        $request->validate([
            'foto' => ['required', 'file', 'max:15360', 'mimes:jpg,jpeg,png,webp,heic'],
        ], [
            'foto.required' => 'Elegí o sacá una foto.',
            'foto.mimes' => 'La foto tiene que ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ]);

        $archivo = $request->file('foto');
        $ruta = 'fotos/jugador_'.$jugador->id.'_'.Str::random(10).'.jpg';
        $jpeg = $this->achicar($archivo->getRealPath());

        if ($jpeg !== null) {
            Storage::disk('local')->put($ruta, $jpeg);
        } else {
            // Sin GD (o formato que GD no lee): se guarda tal cual
            $ext = strtolower($archivo->getClientOriginalExtension() ?: 'jpg');
            $ruta = $archivo->storeAs('fotos', 'jugador_'.$jugador->id.'_'.Str::random(10).'.'.$ext, 'local');
        }

        if ($jugador->foto) {
            Storage::disk('local')->delete($jugador->foto);
        }
        $jugador->forceFill(['foto' => $ruta])->save();

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'url' => $jugador->fotoUrl()])
            : back()->with('ok', 'Foto guardada.');
    }

    public function ver(Jugador $jugador)
    {
        $disco = Storage::disk('local');
        abort_unless($jugador->foto && $disco->exists($jugador->foto), 404);

        return response()->file($disco->path($jugador->foto), [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function quitar(Jugador $jugador)
    {
        if ($jugador->foto) {
            Storage::disk('local')->delete($jugador->foto);
            $jugador->forceFill(['foto' => null])->save();
        }

        return back()->with('ok', 'Foto quitada.');
    }

    /** Achica a 800 px, corrige la orientación de las fotos de celular y devuelve un JPG (o null si no hay GD). */
    private function achicar(string $origen): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $datos = @file_get_contents($origen);
        $img = $datos !== false ? @imagecreatefromstring($datos) : false;
        if (! $img) {
            return null;
        }

        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($origen);
            $giro = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($giro !== 0 && ($rotada = imagerotate($img, $giro, 0))) {
                $img = $rotada;
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $escala = min(1, self::LADO_MAXIMO / max($w, $h));
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));
        $final = imagecreatetruecolor($nw, $nh);
        imagefill($final, 0, 0, imagecolorallocate($final, 255, 255, 255)); // fondo blanco para PNG transparentes
        imagecopyresampled($final, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($final, null, 85);

        return ob_get_clean() ?: null;
    }
}
