<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Adjunto extends Model
{
    protected $table = 'adjuntos';

    public const TIPOS = [
        'Ficha del partido', 'Receta', 'Radiografía', 'Resonancia', 'Ecografía', 'Historia clínica',
        'Certificado médico', 'Factura / comprobante', 'Comprobante de transferencia', 'Denuncia al seguro', 'Foto', 'Otro',
    ];

    protected $fillable = ['adjuntable_type', 'adjuntable_id', 'tipo_documento', 'nombre_original', 'ruta', 'mime', 'tamano', 'user_id'];

    public function adjuntable(): MorphTo
    {
        return $this->morphTo();
    }

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function tamanoTexto(): string
    {
        $kb = $this->tamano / 1024;

        return $kb > 1024 ? number_format($kb / 1024, 1, ',', '.').' MB' : number_format($kb, 0, ',', '.').' KB';
    }

    protected static function booted(): void
    {
        static::deleting(function (Adjunto $a) {
            Storage::disk('local')->delete($a->ruta);
        });
    }
}
