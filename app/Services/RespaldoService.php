<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Respaldo;
use App\Models\RespaldoArchivo;
use App\Support\Marca;
use App\Support\Respaldo\Cifrado;
use App\Support\Respaldo\ClienteDrive;
use App\Support\Respaldo\ImportarSql;
use App\Support\Respaldo\VolcadoSql;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Copias de seguridad del club:
 *  - Google Drive (cifradas): copia completa (base + todos los adjuntos en un .zip.enc). Diaria.
 *    Además cada adjunto se sube suelto (solo los nuevos o modificados) para poder recuperarlos de a uno.
 *  - Servidor (sin cifrar, dentro de storage/app/private): base + adjuntos en un .zip. Semanal.
 */
class RespaldoService
{
    // ---------- Estado de la configuración ----------
    /**
     * Credenciales de la aplicación de Google: la propia del club (si la cargó) o la de HB.
     *
     * @return array{id:string, secreto:string, propia:bool}
     */
    public function credenciales(): array
    {
        $id = trim((string) cfg('google_propio_id', ''));
        if ($id !== '') {
            try {
                $secreto = cfg('google_propio_secreto') ? Crypt::decryptString(cfg('google_propio_secreto')) : '';
            } catch (Throwable) {
                $secreto = '';
            }

            return ['id' => $id, 'secreto' => $secreto, 'propia' => true];
        }

        return ['id' => (string) config('respaldos.google.client_id'), 'secreto' => (string) config('respaldos.google.client_secret'), 'propia' => false];
    }

    public function googleConfigurado(): bool
    {
        $c = $this->credenciales();

        return $c['id'] !== '' && $c['secreto'] !== '';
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

        $c = $this->credenciales();

        return new ClienteDrive($c['id'], $c['secreto'], $token);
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
        foreach (['base' => 'Copias completas', 'adjuntos' => 'Archivos adjuntos'] as $clave => $nombre) {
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

            // 2) Copia COMPLETA (base + todos los adjuntos en un solo archivo, igual que la del servidor), cifrada
            $tmp = $this->dirTemporal();
            $zipRuta = $tmp.'/copia.zip';
            $enc = $tmp.'/copia.enc';
            [$info, $adjuntos] = $this->armarZip($zipRuta);
            Cifrado::cifrarArchivo($zipRuta, $enc, $clave);
            @unlink($zipRuta);
            $nombre = 'copia_'.now()->format('Y-m-d_His').'.zip.enc';
            $id = $d->subir($enc, $nombre, $c['base']);
            $r->fill([
                'archivo' => $nombre,
                'drive_id' => $id,
                'bytes' => filesize($enc),
                'clave_huella' => self::huella($clave),
                'mensaje' => "Copia completa: base ({$info['filas']} registros) y {$adjuntos} adjuntos.",
            ]);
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
            $nombre = 'copia_'.now()->format('Y-m-d_His').'.zip';
            [$info, $adjuntos] = $this->armarZip($dir.'/'.$nombre);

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

    /**
     * Arma la copia completa en un .zip: base.sql.gz + archivos/ (adjuntos, fotos, marca).
     *
     * @return array{0:array, 1:int} [info del volcado, cantidad de adjuntos]
     */
    private function armarZip(string $destino): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Falta la extensión zip de PHP.');
        }
        $gz = $this->dirTemporal().'/base_'.Str::random(6).'.sql.gz';
        $info = $this->volcarBase($gz);
        $zip = new \ZipArchive;
        if ($zip->open($destino, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($gz);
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

        return [$info, $adjuntos];
    }

    /** Baja una copia de Drive y la descifra con la clave actual. Devuelve la ruta del .sql.gz temporal. */
    public function descargarDescifrada(Respaldo $r, ?string $claveManual = null, ?string $tmp = null): string
    {
        $clave = $claveManual ?: ($this->clave() ?? throw new RuntimeException('Falta la clave de cifrado.'));
        if ($r->clave_huella && $r->clave_huella !== self::huella($clave)) {
            throw new RuntimeException('Esta copia se cifró con otra clave (una anterior). Para usarla, entrá a Restaurar y escribí esa clave en "Clave de la copia".');
        }
        $tmp ??= $this->dirTemporal();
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

    // ---------- Restauración ----------
    /** Carpeta de trabajo de la restauración (aparte de la temporal de las copias). */
    public function dirRestaurar(): string
    {
        $dir = storage_path('app/private/respaldos/restaurar');
        $this->borrarDirectorio($dir);
        @mkdir($dir, 0700, true);

        return $dir;
    }

    /**
     * Prepara la copia a restaurar y devuelve [ruta del .sql.gz, carpeta con adjuntos o null].
     * $origen: un Respaldo del historial, o la ruta de un archivo subido (.sql.gz.enc, .zip o .sql.gz).
     *
     * @return array{0:string, 1:?string}
     */
    public function prepararRestauracion(Respaldo|string $origen, ?string $nombreOriginal, ?string $claveManual): array
    {
        $dir = $this->dirRestaurar();
        if ($origen instanceof Respaldo) {
            if ($origen->destino === 'drive') {
                $archivo = $this->descargarDescifrada($origen, $claveManual, $dir);
                if (self::esZip($archivo)) { // copia completa (desde la v11)
                    $zip = $dir.'/copia_drive.zip';
                    rename($archivo, $zip);
                    $res = $this->extraerZip($zip, $dir);
                    @unlink($zip);

                    return $res;
                }
                ImportarSql::verificar($archivo); // copias viejas: solo la base

                return [$archivo, null];
            }
            $zip = $this->rutaLocal($origen) ?? throw new RuntimeException('La copia ya no está en el servidor.');

            return $this->extraerZip($zip, $dir);
        }

        $nombre = strtolower((string) $nombreOriginal);
        if (str_ends_with($nombre, '.zip')) {
            return $this->extraerZip($origen, $dir);
        }
        if (str_ends_with($nombre, '.enc')) {
            $clave = $claveManual ?: ($this->clave() ?? throw new RuntimeException('Escribí la clave de cifrado de la copia.'));
            $plano = $dir.'/descifrado.tmp';
            try {
                Cifrado::descifrarArchivo($origen, $plano, $clave);
            } catch (Throwable $e) {
                throw new RuntimeException('No se pudo descifrar: '.$e->getMessage());
            }
            if (self::esZip($plano)) { // copia completa de Drive (.zip.enc)
                $zip = $dir.'/copia_drive.zip';
                rename($plano, $zip);
                $res = $this->extraerZip($zip, $dir);
                @unlink($zip);

                return $res;
            }
            $gz = $dir.'/base.sql.gz';
            rename($plano, $gz);
            ImportarSql::verificar($gz);

            return [$gz, null];
        }
        if (str_ends_with($nombre, '.sql.gz') || str_ends_with($nombre, '.gz')) {
            $gz = $dir.'/base.sql.gz';
            copy($origen, $gz);
            ImportarSql::verificar($gz);

            return [$gz, null];
        }
        throw new RuntimeException('Formato no reconocido. Subí una copia de Drive (.zip.enc o .sql.gz.enc), una del servidor (.zip) o una base (.sql.gz).');
    }

    private static function esZip(string $ruta): bool
    {
        $f = @fopen($ruta, 'rb');
        $ini = $f ? fread($f, 4) : '';
        $f && fclose($f);

        return $ini === "PK\x03\x04";
    }

    /**
     * Reemplaza TODOS los datos por los de la copia. Antes hay que hacer la copia de seguridad del estado actual.
     * Conserva la configuración de las copias (conexión con Drive, clave, horarios) y el historial.
     */
    public function restaurar(string $gz, ?string $dirAdjuntos, bool $adjuntosDrive, ?string $claveManual, ?int $userId, string $descripcion, ?string $zipRescate = null): Respaldo
    {
        $candado = Cache::lock('respaldo-en-curso', 3600);
        if (! $candado->get()) {
            throw new RuntimeException('Hay una copia en curso. Esperá a que termine.');
        }
        @set_time_limit(0);
        try {
            // 1) Lo que se conserva
            $config = DB::table('configuraciones')->where(fn ($q) => $q->where('clave', 'like', 'google\_%')->orWhere('clave', 'like', 'respaldo\_%'))
                ->get(['clave', 'valor'])->map(fn ($r) => (array) $r)->all();
            $historial = DB::table('respaldos')->get()->map(fn ($r) => (array) $r)->all();
            $indice = DB::table('respaldo_archivos')->get()->map(fn ($r) => (array) $r)->all();
            $auditoria = $this->guardarAuditoria();

            // 2) La base
            $conexion = config('database.connections.'.config('database.default'));
            try {
                $importador = ImportarSql::desdeConfig($conexion);
                $importador->vaciar();
                $sentencias = $importador->importar($gz);
            } catch (Throwable $e) {
                // Se cortó a la mitad: volver a dejar la base como estaba, con la copia previa
                report($e);
                $motivo = Str::limit($e->getMessage(), 200);
                try {
                    if (! $zipRescate || ! is_file($zipRescate)) {
                        throw new RuntimeException('no está la copia previa');
                    }
                    [$gzPrevia] = $this->extraerZip($zipRescate, $this->dirRestaurar());
                    $rescate = ImportarSql::desdeConfig($conexion);
                    $rescate->vaciar();
                    $rescate->importar($gzPrevia);
                    $this->reponerConservado($config, $historial, $indice, $auditoria);
                } catch (Throwable $e2) {
                    report($e2);
                    throw new RuntimeException("Falló a la mitad ({$motivo}) y no se pudo volver atrás solo. Restaurá la copia \"antes de restaurar\" del historial (o el archivo {$zipRescate}) con phpMyAdmin.");
                }
                throw new RuntimeException("Falló a la mitad ({$motivo}). Se volvió a dejar todo como estaba antes.");
            }
            DB::purge();
            DB::reconnect();
            Artisan::call('migrate', ['--force' => true]); // por si la copia es de una versión anterior

            // 3) Volver a poner lo conservado
            $this->reponerConservado($config, $historial, $indice, $auditoria);
            $usuarios = DB::table('users')->pluck('id')->flip();

            // 4) Archivos adjuntos
            $detalleAdj = 'Adjuntos: no se tocaron.';
            if ($dirAdjuntos) {
                $n = $this->copiarAdjuntos($dirAdjuntos);
                $detalleAdj = "Adjuntos: {$n} recuperados de la copia.";
            } elseif ($adjuntosDrive) {
                $clave = $claveManual ?: $this->clave();
                if (! $clave || ! $this->driveConectado()) {
                    $detalleAdj = 'Adjuntos: no se pudieron bajar (falta conectar Drive o la clave). Usá "Recuperar adjuntos desde Drive".';
                } else {
                    [$b, $ig, $err] = $this->restaurarAdjuntosDrive($clave);
                    $detalleAdj = "Adjuntos desde Drive: {$b} recuperados, {$ig} ya estaban bien".($err ? ", {$err} con error" : '').'.';
                }
            }

            return Respaldo::create([
                'destino' => 'restaurar', 'origen' => 'manual', 'estado' => 'ok', 'user_id' => isset($usuarios[$userId]) ? $userId : null,
                'mensaje' => "Se restauró {$descripcion} ({$sentencias} sentencias). {$detalleAdj}", 'terminado_at' => now(),
            ]);
        } finally {
            $this->borrarDirectorio(storage_path('app/private/respaldos/restaurar'));
            if (isset($auditoria) && $auditoria) {
                @unlink($auditoria);
            }
            $candado->release();
        }
    }

    /**
     * Baja de Drive los adjuntos que faltan o están distintos, según el índice de la base.
     *
     * @return array{0:int,1:int,2:int} [recuperados, ya estaban bien, con error]
     */
    public function restaurarAdjuntosDrive(string $clave, ?callable $avance = null): array
    {
        $drive = $this->cliente();
        $base = storage_path('app/private');
        $tmp = storage_path('app/private/respaldos/tmp_adjuntos');
        @mkdir($tmp, 0700, true);
        $bajados = $iguales = $errores = 0;

        foreach (RespaldoArchivo::whereNotNull('drive_id')->orderBy('id')->cursor() as $a) {
            $avance && $avance($a);
            if (! self::rutaSegura($a->ruta)) {
                $errores++;

                continue;
            }
            $destino = $base.'/'.$a->ruta;
            if (is_file($destino) && sha1_file($destino) === $a->sha1) {
                $iguales++;

                continue;
            }
            try {
                @mkdir(dirname($destino), 0755, true);
                $drive->descargar($a->drive_id, $tmp.'/archivo.enc');
                Cifrado::descifrarArchivo($tmp.'/archivo.enc', $destino.'.parcial', $clave);
                if (sha1_file($destino.'.parcial') !== $a->sha1) {
                    throw new RuntimeException('el contenido no coincide');
                }
                rename($destino.'.parcial', $destino);
                $bajados++;
            } catch (Throwable $e) {
                @unlink($destino.'.parcial');
                $errores++;
                report($e);
            }
            @unlink($tmp.'/archivo.enc');
        }
        @rmdir($tmp);

        return [$bajados, $iguales, $errores];
    }

    /** Después de importar: vuelve a poner la configuración de copias, el historial y el índice de adjuntos. */
    private function reponerConservado(array $config, array $historial, array $indice, ?string $auditoria = null): void
    {
        DB::purge();
        DB::reconnect();
        foreach ($config as $c) {
            DB::table('configuraciones')->updateOrInsert(['clave' => $c['clave']], ['valor' => $c['valor'], 'updated_at' => now()]);
        }
        $usuarios = DB::table('users')->pluck('id')->flip();
        DB::table('respaldos')->delete();
        foreach (array_chunk($historial, 200) as $lote) {
            DB::table('respaldos')->insert(array_map(function ($r) use ($usuarios) {
                if ($r['user_id'] && ! isset($usuarios[$r['user_id']])) {
                    $r['user_id'] = null;
                }

                return $r;
            }, $lote));
        }
        $rutas = DB::table('respaldo_archivos')->pluck('ruta')->flip();
        foreach ($indice as $a) {
            if (! isset($rutas[$a['ruta']])) {
                unset($a['id']);
                DB::table('respaldo_archivos')->insert($a);
            }
        }
        $this->reponerAuditoria($auditoria);
        Cache::forget('configuracion');
    }

    /** La auditoría no se pierde al restaurar: se guarda aparte (una fila JSON por línea) y se vuelve a poner. */
    private function guardarAuditoria(): ?string
    {
        if (! Schema::hasTable('auditoria')) {
            return null;
        }
        $archivo = storage_path('app/private/respaldos/auditoria_'.Str::random(8).'.jsonl');
        @mkdir(dirname($archivo), 0700, true);
        $f = fopen($archivo, 'w');
        foreach (DB::table('auditoria')->orderBy('id')->cursor() as $r) {
            fwrite($f, json_encode((array) $r, JSON_UNESCAPED_UNICODE)."\n");
        }
        fclose($f);

        return $archivo;
    }

    private function reponerAuditoria(?string $archivo): void
    {
        if (! $archivo || ! is_file($archivo) || ! Schema::hasTable('auditoria')) {
            return;
        }
        $usuarios = DB::table('users')->pluck('id')->flip();
        DB::table('auditoria')->delete();
        $lote = [];
        $f = fopen($archivo, 'r');
        while (($linea = fgets($f)) !== false) {
            $r = json_decode($linea, true);
            if (! is_array($r)) {
                continue;
            }
            if ($r['user_id'] && ! isset($usuarios[$r['user_id']])) {
                $r['user_id'] = null;
            }
            $lote[] = $r;
            if (count($lote) >= 300) {
                DB::table('auditoria')->insert($lote);
                $lote = [];
            }
        }
        fclose($f);
        if ($lote) {
            DB::table('auditoria')->insert($lote);
        }
    }

    /** @return array{0:string, 1:?string} */
    private function extraerZip(string $zipRuta, string $dir): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Falta la extensión zip de PHP.');
        }
        $zip = new \ZipArchive;
        if ($zip->open($zipRuta) !== true) {
            throw new RuntimeException('El .zip no se pudo abrir.');
        }
        if ($zip->locateName('base.sql.gz') === false) {
            $zip->close();
            throw new RuntimeException('El .zip no es una copia del sistema (no tiene base.sql.gz).');
        }
        $adjuntos = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($n === 'base.sql.gz' || (str_starts_with($n, 'archivos/') && ! str_ends_with($n, '/') && self::rutaSegura(substr($n, 9)))) {
                $destino = $dir.'/'.$n;
                @mkdir(dirname($destino), 0700, true);
                $in = $zip->getStream($n);
                $out = fopen($destino, 'wb');
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
                $adjuntos = $adjuntos || $n !== 'base.sql.gz';
            }
        }
        $zip->close();
        ImportarSql::verificar($dir.'/base.sql.gz');

        return [$dir.'/base.sql.gz', $adjuntos ? $dir.'/archivos' : null];
    }

    private function copiarAdjuntos(string $origen): int
    {
        $base = storage_path('app/private');
        $n = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($origen, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($origen) + 1));
            if (! $f->isFile() || ! self::rutaSegura($rel)) {
                continue;
            }
            @mkdir(dirname($base.'/'.$rel), 0755, true);
            copy($f->getPathname(), $base.'/'.$rel);
            $n++;
        }

        return $n;
    }

    /** Solo rutas dentro de las carpetas que se respaldan, sin "..". */
    private static function rutaSegura(string $rel): bool
    {
        $primera = explode('/', $rel)[0];

        return ! str_contains($rel, '..') && ! str_starts_with($rel, '/') && ! str_contains($rel, ':')
            && in_array($primera, (array) config('respaldos.carpetas', []), true);
    }

    private function borrarDirectorio(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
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
