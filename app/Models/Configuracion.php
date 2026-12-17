<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Configuracion extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Configuración';

    public function auditoriaNombre(): string
    {
        return 'la configuración "'.$this->clave.'"';
    }

    /** Valores que no se muestran en la auditoría */
    public function auditoriaOcultar(): bool
    {
        return (bool) preg_match('/clave|token|secreto|password/', (string) $this->clave);
    }

    /** Datos técnicos que se guardan solos: no se anotan */
    public function auditoriaOmitir(): bool
    {
        return (bool) preg_match('/^(google_carpeta_|logo_version)/', (string) $this->clave);
    }

    protected $table = 'configuraciones';

    protected $fillable = ['clave', 'valor'];

    public static function valor(string $clave, ?string $porDefecto = null): ?string
    {
        $todas = Cache::rememberForever('configuracion', fn () => static::pluck('valor', 'clave')->all());

        return $todas[$clave] ?? $porDefecto;
    }

    public static function guardar(string $clave, ?string $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        Cache::forget('configuracion');
    }
}
