<?php

namespace App\Support;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Anota en la auditoría lo que hace cada usuario.
 *  - Automático: alta / modificación / eliminación de los modelos con el trait Auditable.
 *  - A mano: Auditor::registrar('descarga', 'Siniestros', 'Descargó la presentación de ...', $modelo)
 */
class Auditor
{
    /** Campos que nunca se guardan con su valor */
    private const SECRETOS = ['password', 'remember_token', 'token', 'google_token', 'respaldo_clave', 'correo_clave', 'google_propio_secreto', 'token_publico'];

    /** Campos que no aportan (se ignoran en las modificaciones) */
    private const IGNORAR = ['updated_at', 'created_at', 'remember_token'];

    private static bool $pausado = false;

    /** Para operaciones masivas que se anotan con un solo registro */
    public static function sinRegistrar(callable $f): mixed
    {
        $antes = self::$pausado;
        self::$pausado = true;
        try {
            return $f();
        } finally {
            self::$pausado = $antes;
        }
    }

    public static function registrar(string $accion, ?string $modulo, string $descripcion, ?Model $modelo = null, ?array $cambios = null, ?int $jugadorId = null): void
    {
        if (self::$pausado) {
            return;
        }
        try {
            $u = Auth::user();
            $req = app()->runningInConsole() ? null : request();
            $datos = [
                'user_id' => $u?->id,
                'usuario' => $u?->name ?? (app()->runningInConsole() ? 'Sistema (tarea programada / consola)' : null),
                'accion' => $accion,
                'modulo' => $modulo,
                'modelo_type' => $modelo ? ($modelo->getMorphClass()) : null,
                'modelo_id' => $modelo?->getKey(),
                'jugador_id' => $jugadorId ?? ($modelo && method_exists($modelo, 'auditoriaJugadorId') ? $modelo->auditoriaJugadorId() : null),
                'descripcion' => Str::limit($descripcion, 495),
                'cambios' => $cambios ?: null,
                'ip' => $req?->ip(),
                'agente' => $req ? Str::limit((string) $req->userAgent(), 250, '') : null,
            ];
            try {
                Auditoria::create($datos);
            } catch (\Illuminate\Database\QueryException $e) {
                // p. ej. después de restaurar una copia el usuario puede no existir: se guarda con el nombre solamente
                Auditoria::create(['user_id' => null] + $datos);
            }
        } catch (\Throwable $e) {
            // La auditoría nunca debe trabar el trabajo (por ejemplo, durante una instalación o restauración)
            report($e);
        }
    }

    /** Cambios de un modelo: {campo: [antes, después]} sin secretos ni campos irrelevantes. */
    public static function cambios(Model $m, bool $creado = false): array
    {
        $salida = [];
        $ocultar = method_exists($m, 'auditoriaOcultar') && $m->auditoriaOcultar();
        $campos = $creado ? $m->getAttributes() : $m->getChanges();
        foreach ($campos as $campo => $nuevo) {
            if (in_array($campo, self::IGNORAR, true) || $campo === $m->getKeyName()) {
                continue;
            }
            $antes = $creado ? null : $m->getOriginal($campo);
            if (self::esSecreto($campo) || ($ocultar && $campo === 'valor')) {
                $salida[$campo] = ['•••', '•••'];

                continue;
            }
            $a = self::texto($antes);
            $n = self::texto($nuevo);
            if ($a !== $n) {
                $salida[$campo] = [$a, $n];
            }
        }

        return $salida;
    }

    public static function esSecreto(string $campo): bool
    {
        foreach (self::SECRETOS as $s) {
            if ($campo === $s || str_contains($campo, 'password') || str_ends_with($campo, '_clave') || str_contains($campo, 'secreto')) {
                return true;
            }
        }

        return false;
    }

    private static function texto(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('d/m/Y H:i') === $v->format('d/m/Y 00:00') ? $v->format('d/m/Y') : $v->format('d/m/Y H:i');
        }
        if (is_bool($v)) {
            return $v ? 'sí' : 'no';
        }
        if (is_array($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})( 00:00:00)?$/', $v, $m)) {
            return "{$m[3]}/{$m[2]}/{$m[1]}";
        }

        return Str::limit((string) $v, 200);
    }
}
