<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Adjunto extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Documentos';

    public function auditoriaNombre(): string
    {
        return 'el documento "'.$this->nombre_original.'"'.($this->tipo_documento ? ' ('.$this->tipo_documento.')' : '');
    }

    public function auditoriaJugadorId(): ?int
    {
        return match ($this->adjuntable_type) {
            'jugador' => (int) $this->adjuntable_id,
            'siniestro' => \App\Models\Siniestro::whereKey($this->adjuntable_id)->value('jugador_id'),
            'atencion' => \App\Models\Siniestro::whereKey(\App\Models\Atencion::whereKey($this->adjuntable_id)->value('siniestro_id'))->value('jugador_id'),
            'gasto' => \App\Models\Siniestro::whereKey(\App\Models\GastoSiniestro::whereKey($this->adjuntable_id)->value('siniestro_id'))->value('jugador_id'),
            default => null,
        };
    }

    protected $table = 'adjuntos';

    /** Tipos de documento del jugador (carnet, DNI...) */
    public const TIPOS_JUGADOR = [
        'Ficha de alta', 'DNI', 'Carnet de jugador', 'Apto médico', 'Autorización de padres', 'Alta en federación / liga', 'Foto', 'Otro',
    ];

    public const TIPOS = [
        'Póliza', 'Ficha del partido', 'Receta', 'Radiografía', 'Resonancia', 'Ecografía', 'Historia clínica',
        'Certificado médico', 'Factura / comprobante', 'Comprobante de transferencia', 'Denuncia al seguro', 'Foto', 'Otro',
    ];

    protected $fillable = ['adjuntable_type', 'adjuntable_id', 'tipo_documento', 'nombre_original', 'ruta', 'mime', 'tamano', 'user_id'];

    /** Permisos según a qué pertenece el archivo: [ver, subir, eliminar] ("a|b" = cualquiera de los dos) */
    public const PERMISOS = [
        'siniestro' => ['siniestros.ver', 'siniestros.editar', 'siniestros.eliminar'],
        'atencion' => ['siniestros.ver', 'siniestros.editar', 'siniestros.eliminar'],
        'gasto' => ['siniestros.ver', 'siniestros.editar', 'siniestros.eliminar'],
        'pago' => ['cuotas.ver', 'cuotas.cobrar', 'cuotas.anular'],
        'poliza' => ['seguros.ver|config.aseguradoras', 'config.aseguradoras', 'config.aseguradoras'],
        'jugador' => ['jugadores.ver', 'jugadores.editar', 'jugadores.eliminar'],
    ];

    /** @param  int  $accion  0 = ver, 1 = subir, 2 = eliminar */
    public static function permisos(string $tipo, int $accion): array
    {
        return explode('|', self::PERMISOS[$tipo][$accion] ?? 'config.usuarios');
    }

    public function puedeEliminar(?User $u): bool
    {
        return (bool) $u?->puedeAlguno(self::permisos($this->adjuntable_type, 2));
    }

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
