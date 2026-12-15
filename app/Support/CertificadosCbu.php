<?php

namespace App\Support;

use App\Models\Configuracion;
use Illuminate\Support\Facades\Storage;

/**
 * Certificados de CBU escaneados y firmados por el tesorero (uno o varios: frente, dorso, varias hojas).
 * Se cargan una vez en Datos del club y van en cada presentación de reintegro.
 * Se guardan en storage/app/private/marca (entran en las copias de seguridad).
 */
class CertificadosCbu
{
    /** @return array<int, array{ruta:string, nombre:string}> solo los que existen */
    public static function lista(): array
    {
        $lista = json_decode((string) cfg('cbu_comprobantes', '[]'), true) ?: [];
        // compatibilidad: versión anterior con un solo archivo
        if (! $lista && ($vieja = cfg('cbu_comprobante'))) {
            $lista = [['ruta' => $vieja, 'nombre' => 'Certificado de CBU.'.pathinfo($vieja, PATHINFO_EXTENSION)]];
        }

        return array_values(array_filter($lista, fn ($c) => ! empty($c['ruta']) && Storage::disk('local')->exists($c['ruta'])));
    }

    public static function agregar(string $ruta, string $nombre): void
    {
        $lista = self::lista();
        $lista[] = ['ruta' => $ruta, 'nombre' => $nombre];
        self::guardar($lista);
    }

    public static function quitar(int $indice): void
    {
        $lista = self::lista();
        if (isset($lista[$indice])) {
            Storage::disk('local')->delete($lista[$indice]['ruta']);
            unset($lista[$indice]);
            self::guardar(array_values($lista));
        }
    }

    private static function guardar(array $lista): void
    {
        Configuracion::guardar('cbu_comprobantes', json_encode(array_values($lista), JSON_UNESCAPED_UNICODE));
        Configuracion::guardar('cbu_comprobante', ''); // la clave vieja ya no se usa
    }
}
