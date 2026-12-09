<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Respaldo;
use App\Models\RespaldoArchivo;
use App\Support\Marca;
use App\Support\Respaldo\Cifrado;
use App\Support\Respaldo\ClienteDrive;
use App\Support\Respaldo\VolcadoSql;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Copias de seguridad del club:
 *  - Google Drive (cifradas): base de datos completa + adjuntos nuevos o modificados. Diaria.
 *  - Servidor (sin cifrar, dentro de storage/app/private): base + adjuntos en un .zip. Semanal.
 */
class RespaldoService
{
    // ---------- Estado de la configuración ----------
    public function googleConfigurado(): bool
    {
        return (bool) config('respaldos.google.client_id') && (bool) config('respaldos.google.client_secret');
    }

    public function driveConectado(): bool
    {
        return $this->googleConfigurado() && (bool) cfg('google_token');
    }

    public function clave(): ?string
    {
        $c = cfg('respaldo_clave');
        if (! $c) {
            return null;
        }
        try {
            return Crypt::decryptString($c);
        } catch (Throwable) {
            return null; // se cambió el APP_KEY: hay que volver a cargar la clave
        }
    }

    public static function huella(string $clave): string
    {
        return substr(hash('sha256', 'gclb|'.$clave), 0, 16);
    }

    public function guardarClave(string $clave): void
    {
        Cifrado::verificarClave($clave);
        Configuracion::guardar('respaldo_clave', Crypt::encryptString($clave));
        Configuracion::guardar('respaldo_clave_fecha', now()->toDateTimeString());
    }

    public function cliente(): ClienteDrive
    {
        if (! $this->driveConectado()) {
            throw new RuntimeException('Google Drive no está conectado.');
        }

        try {
            $token = Crypt::decryptString(cfg('google_token'));
        } catch (Throwable) {
            throw new RuntimeException('No se puede leer la conexión con Google Drive (cambió la APP_KEY). Volvé a conectar Google Drive con la misma cuenta.');
        }

        return new ClienteDrive(config('respaldos.google.client_id'), config('respaldos.google.client_secret'), $token);
    }

    /** Carpetas en Drive (las crea si no existen o si alguien las borró). @return array{raiz:string, base:string, adjuntos:string} */
    public function carpetas(ClienteDrive $d): array
    {
        $raiz = cfg('google_carpeta_raiz');
        if (! $raiz || ! $d->existe($raiz)) {
            $raiz = $d->crearCarpeta('Gestión de Clubes – '.Marca::nombreClub());
            Configuracion::guardar('google_carpeta_raiz', $raiz);
            Configuracion::guardar('google_carpeta_base', '');
            Configuracion::guardar('google_carpeta_adjuntos', '');
            RespaldoArchivo::query()->delete(); // la carpeta es nueva: hay que volver a subir los adjuntos
        }
        $out = ['raiz' => $raiz];
        foreach (['base' => 'Base de datos', 'adjuntos' => 'Archivos adjuntos'] as $clave => $nombre) {
            $id = cfg('google_carpeta_'.$clave);
            if (! $id || ! $d->existe($id)) {
                $id = $d->crearCarpeta($nombre, $raiz);
                Configuracion::guardar('google_carpeta_'.$clave, $id);
                if ($clave === 'adjuntos') {
                    RespaldoArchivo::query()->delete();
                }
            }
            $out[$clave] = $id;
        }

        return $out;
    }

    // ---------- Copias ----------
    public function copiaDrive(string $origen = 'manual', ?int $userId = null): Respaldo
    {
        return $this->ejecutar('drive', $origen, $userId, function (Respaldo $r) {
            $clave = $this->clave() ?? throw new RuntimeException('Falta la clave de cifrado de las copias.');
            $d = $this->cliente();
            $c = $this->carpetas($d);

            // 1) Adjuntos nuevos o modificados (antes que la base, así la base guarda el índice actualizado)
            [$nuevos, $totalAdj] = $this->subirAdjuntos($d, $c['adjuntos'], $clave);

            // 2) Base de datos completa
            $tmp = $this->dirTemporal();
            $gz = $tmp.'/base.sql.gz';
            $enc = $tmp.'/base.enc';
            $info = $this->volcarBase($gz);
            Cifrado::cifrarArchivo($gz, $enc, $clave);
            $nombre = 'base_'.now()->format('Y-m-d_His').'.sql.gz.enc';
            $id = $d->subir($enc, $nombre, $c['base']);
            $r->fill([
                'archivo' => $nombre,
                'drive_id' => $id,
                'bytes' => filesize($enc),
                'clave_huella' => self::huella($clave),
                'mensaje' => "Base: {$info['filas']} registros. Adjuntos: {$nuevos} nuevos de {$totalAdj}.",
            ]);
            @unlink($gz);
            @unlink($enc);

            // 3) Borrar copias viejas de la base
            $borradas = $this->retencionDrive($d, $c['base']);
            if ($borradas) {
                $r->mensaje .= " Se borraron {$borradas} copias viejas.";
            }
        });
    }

    public function copiaLocal(string $origen = 'manual', ?int $userId = null): Respaldo
    {
        return $this->ejecutar('local', $origen, $userId, function (Respaldo $r) {
            if (! class_exists(\ZipArchive::class)) {
                throw new RuntimeException('Falta la extensión zip de PHP.');
            }
            $dir = storage_path('app/private/respaldos/servidor');
            @mkdir($dir, 0700, true);
            $tmp = $this->dirTemporal();
            $gz = $tmp.'/base.sql.gz';
            $info = $this->volcarBase($gz);

            $nombre = 'copia_'.now()->format('Y-m-d_His').'.zip';
            $zip = new \ZipArchive;
            if ($zip->open($dir.'/'.$nombre, \ZipArchive::CREATE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo de la copia.');
            }
            $zip->addFile($gz, 'base.sql.gz');
            $adjuntos = 0;
            foreach ($this->archivosAdjuntos() as $rel => $abs) {
                $zip->addFile($abs, 'archivos/'.$rel);
                $adjuntos++;
            }
            $zip->close();
            @unlink($gz);

            $r->fill([
                'archivo' => $nombre,
                'bytes' => filesize($dir.'/'.$nombre),
                'mensaje' => "Base: {$info['filas']} registros. Adjuntos: {$adjuntos}.",
            ]);

            // Conservar solo las últimas N
            $guardar = max(1, (int) cfg('respaldo_local_cantidad', '4'));
            $viejas = Respaldo::where('destino', 'local')->where('estado', 'ok')->whereNotNull('archivo')
                ->orderByDesc('id')->skip($guardar - 1)->take(1000)->get();
            foreach ($viejas as $v) {
                @unlink($dir.'/'.$v->archivo);
                $v->update(['archivo' => null, 'mensaje' => trim($v->mensaje.' (borrada por antigüedad)')]);
            }
        });
    }

    /** Lo que corre el cron cada 15 minutos. Devuelve lo que hizo. */
    public function programado(): array
    {
        $hechas = [];
        $ahora = now();
        $hora = (int) cfg('respaldo_hora', '3');

        if (cfg('respaldo_drive_activo') === '1' && $this->driveConectado() && $this->clave() && $ahora->hour >= $hora) {
            $hoyOk = Respaldo::where('destino', 'drive')->where('estado', 'ok')->where('created_at', '>=', $ahora->copy()->startOfDay())->exists();
            $intentoReciente = Respaldo::where('destino', 'drive')->where('created_at', '>=', $ahora->copy()->subHours(2))->exists();
            if (! $hoyOk && ! $intentoReciente) {
                $hechas[] = $this->copiaDrive('programada');
            }
        }

        if (cfg('respaldo_local_activo') === '1' && $ahora->dayOfWeek === (int) cfg('respaldo_local_dia', '0') && $ahora->hour >= $hora) {
            $semanaOk = Respaldo::where('destino', 'local')->where('estado', 'ok')->where('created_at', '>=', $ahora->copy()->subDays(6))->exists();
            $intentoReciente = Respaldo::where('destino', 'local')->where('created_at', '>=', $ahora->copy()->subHours(2))->exists();
            if (! $semanaOk && ! $intentoReciente) {
                $hechas[] = $this->copiaLocal('programada');
            }
        }

        return $hechas;
    }

    /** Para el aviso en el Inicio. @return array{alerta:?string, ultima:?Respaldo} */
    public function estado(): array
    {
        $ultima = Respaldo::where('destino', 'drive')->where('estado', 'ok')->latest('id')->first();
        $ultimoIntento = Respaldo::where('destino', 'drive')->where('estado', '!=', 'en_curso')->latest('id')->first();
        $alerta = null;
        if (cfg('respaldo_drive_activo') === '1') {
            if (! $this->driveConectado() || ! $this->clave()) {
                $alerta = 'Las copias en Google Drive están activadas, pero falta conectar Drive o cargar la clave.';
            } elseif ($ultimoIntento && $ultimoIntento->estado === 'error') {
                $alerta = 'Falló la última copia en Google Drive: '.Str::limit((string) $ultimoIntento->mensaje, 160);
            } elseif (! $ultima || $ultima->created_at->lt(now()->subHours(50))) {
                $alerta = 'No hay copias en Google Drive de los últimos dos días. Revisá la tarea programada.';
            }
        } elseif (Respaldo::count() === 0) {
            $alerta = 'Todavía no configuraste las copias de seguridad.';
        }

        return ['alerta' => $alerta, 'ultima' => $ultima];
    }

    /** Baja una copia de Drive y la descifra con la clave actual. Devuelve la ruta del .sql.gz temporal. */
    public function descargarDescifrada(Respaldo $r): string
    {
        $clave = $this->clave() ?? throw new RuntimeException('Falta la clave de cifrado.');
        if ($r->clave_huella && $r->clave_huella !== self::huella($clave)) {
            throw new RuntimeException('Esta copia se cifró con una clave anterior. Bajala desde Google Drive y descifrala con esa clave (ver LEEME).');
        }
        $tmp = $this->dirTemporal();
        $enc = $tmp.'/descarga.enc';
        $gz = $tmp.'/'.preg_replace('/\.enc$/', '', $r->archivo ?: 'base.sql.gz');
        $this->cliente()->descargar($r->drive_id, $enc);
        Cifrado::descifrarArchivo($enc, $gz, $clave);
        @unlink($enc);

        return $gz;
    }

    public function rutaLocal(Respaldo $r): ?string
    {
        $p = storage_path('app/private/respaldos/servidor/'.$r->archivo);

        return $r->archivo && is_file($p) ? $p : null;
    }

    // ---------- Internos ----------
    private function ejecutar(string $destino, string $origen, ?int $userId, callable $trabajo): Respaldo
    {
        $candado = Cache::lock('respaldo-en-curso', 3600);
        if (! $candado->get()) {
            throw new RuntimeException('Ya hay una copia en curso. Esperá a que termine.');
        }
        @set_time_limit(0);
        $r = Respaldo::create(['destino' => $destino, 'origen' => $origen, 'estado' => 'en_curso', 'user_id' => $userId]);
        try {
            $trabajo($r);
            $r->estado = 'ok';
        } catch (Throwable $e) {
            $r->estado = 'error';
            $r->mensaje = Str::limit($e->getMessage(), 900);
            report($e);
        } finally {
            $r->terminado_at = now();
            $r->save();
            $this->limpiarTemporal();
            $candado->release();
        }

        return $r;
    }

    private function volcarBase(string $destinoGz): array
    {
        $conexion = config('database.connections.'.config('database.default'));
        if (! in_array($conexion['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Las copias funcionan con MySQL o MariaDB.');
        }
        $info = VolcadoSql::desdeConfig($conexion)->volcar($destinoGz);
        // Verificación: el archivo tiene que terminar con la marca de volcado completo
        $fin = '';
        $h = gzopen($destinoGz, 'rb');
        while (! gzeof($h)) {
            $fin = substr($fin.gzread($h, 65536), -200);
        }
        gzclose($h);
        if (! str_contains($fin, VolcadoSql::FIN)) {
            throw new RuntimeException('La copia de la base quedó incompleta.');
        }

        return $info;
    }

    /** @return array{0:int,1:int} [subidos, total] */
    private function subirAdjuntos(ClienteDrive $d, string $carpeta, string $clave): array
    {
        $tmp = $this->dirTemporal();
        $huella = self::huella($clave);
        $nuevos = 0;
        $total = 0;
        foreach ($this->archivosAdjuntos() as $rel => $abs) {
            $total++;
            $tam = filesize($abs);
            $mtime = filemtime($abs);
            $reg = RespaldoArchivo::where('ruta', $rel)->first();
            if ($reg && (int) $reg->tamano === $tam && (int) $reg->mtime === $mtime) {
                continue; // sin cambios
            }
            $sha1 = sha1_file($abs);
            if ($reg && $reg->sha1 === $sha1) {
                $reg->update(['mtime' => $mtime, 'tamano' => $tam]);

                continue;
            }
            // Mismo contenido ya subido con otro nombre: se reutiliza
            $igual = RespaldoArchivo::where('sha1', $sha1)->first();
            $driveId = $igual?->drive_id;
            if (! $driveId) {
                $enc = $tmp.'/adj.enc';
                Cifrado::cifrarArchivo($abs, $enc, $clave);
                $driveId = $d->subir($enc, $sha1.'_'.$huella.'.enc', $carpeta);
                @unlink($enc);
                $nuevos++;
            }
            RespaldoArchivo::updateOrCreate(['ruta' => $rel], ['sha1' => $sha1, 'tamano' => $tam, 'mtime' => $mtime, 'drive_id' => $driveId]);
        }

        return [$nuevos, $total];
    }

    /** @return iterable<string,string> ruta relativa => ruta absoluta */
    private function archivosAdjuntos(): iterable
    {
        $base = storage_path('app/private');
        foreach ((array) config('respaldos.carpetas', []) as $carpeta) {
            $dir = $base.'/'.$carpeta;
            if (! is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && $f->getFilename() !== '.gitignore') {
                    yield str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1)) => $f->getPathname();
                }
            }
        }
    }

    private function retencionDrive(ClienteDrive $d, string $carpeta): int
    {
        $ids = self::aBorrar($d->listar($carpeta), date('Y-m'), (int) config('respaldos.drive_diarias', 30), (int) config('respaldos.drive_mensuales', 12));
        foreach ($ids as $id) {
            $d->borrar($id);
            Respaldo::where('drive_id', $id)->update(['drive_id' => null, 'mensaje' => DB::raw("CONCAT(COALESCE(mensaje,''), ' (borrada de Drive por antigüedad)')")]);
        }

        return count($ids);
    }

    /**
     * Qué copias borrar: se conservan las $diarias más nuevas y, de los últimos $mensuales meses,
     * la primera copia de cada mes. $archivos viene del más nuevo al más viejo.
     *
     * @param  array<int, array{id:string, createdTime:string}>  $archivos
     * @return string[] ids a borrar
     */
    public static function aBorrar(array $archivos, string $mesActual, int $diarias, int $mensuales): array
    {
        [$a, $m] = array_map('intval', explode('-', $mesActual));
        $total = $a * 12 + ($m - 1) - ($mensuales - 1);
        $desde = sprintf('%04d-%02d', intdiv($total, 12), $total % 12 + 1);

        $primeroDelMes = [];
        foreach (array_reverse($archivos) as $f) { // del más viejo al más nuevo
            $primeroDelMes[substr($f['createdTime'], 0, 7)] ??= $f['id'];
        }
        $borrar = [];
        foreach (array_values($archivos) as $i => $f) {
            $mes = substr($f['createdTime'], 0, 7);
            $esMensual = ($primeroDelMes[$mes] ?? null) === $f['id'] && $mes >= $desde;
            if ($i >= $diarias && ! $esMensual) {
                $borrar[] = $f['id'];
            }
        }

        return $borrar;
    }

    private function dirTemporal(): string
    {
        $dir = storage_path('app/private/respaldos/tmp');
        @mkdir($dir, 0700, true);

        return $dir;
    }

    private function limpiarTemporal(): void
    {
        foreach (glob(storage_path('app/private/respaldos/tmp/*')) ?: [] as $f) {
            if (is_file($f) && ! str_ends_with($f, '.sql.gz')) {
                @unlink($f);
            }
        }
    }
}
