<?php

namespace App\Support\Respaldo;

use RuntimeException;

/**
 * Cliente mínimo de Google Drive (API v3) con permiso "drive.file":
 * el sistema solo puede ver y modificar los archivos que él mismo creó.
 * Usa la extensión curl de PHP; no depende de Laravel.
 */
class ClienteDrive
{
    private const PEDAZO = 8388608; // 8 MB por pedido al subir

    private ?string $acceso = null;

    public function __construct(
        private string $clientId,
        private string $secreto,
        private string $refreshToken,
        private array $urls = [],
    ) {
        $this->urls += self::urlsPorDefecto();
    }

    public static function urlsPorDefecto(): array
    {
        return [
            'token' => 'https://oauth2.googleapis.com/token',
            'device' => 'https://oauth2.googleapis.com/device/code',
            'api' => 'https://www.googleapis.com/drive/v3',
            'upload' => 'https://www.googleapis.com/upload/drive/v3',
        ];
    }

    // ---------- Conexión con código (google.com/device): no depende del dominio de cada instalación ----------
    public const ALCANCE = 'https://www.googleapis.com/auth/drive.file openid email';

    /**
     * Pide un código para que la persona lo escriba en google.com/device.
     *
     * @return array{device_code:string, user_code:string, verification_url:string, expires_in:int, interval:int}
     */
    public static function pedirCodigo(string $clientId, array $urls = []): array
    {
        $urls += self::urlsPorDefecto();
        $r = self::pedido('POST', $urls['device'], [], http_build_query(['client_id' => $clientId, 'scope' => self::ALCANCE]),
            ['Content-Type: application/x-www-form-urlencoded']);
        $j = self::json($r, 'Google no dio el código de conexión');
        if (empty($j['device_code']) || empty($j['user_code'])) {
            throw new RuntimeException('Google no dio el código de conexión.');
        }

        return [
            'device_code' => $j['device_code'],
            'user_code' => $j['user_code'],
            'verification_url' => $j['verification_url'] ?? $j['verification_uri'] ?? 'https://www.google.com/device',
            'expires_in' => (int) ($j['expires_in'] ?? 1800),
            'interval' => max(3, (int) ($j['interval'] ?? 5)),
        ];
    }

    /**
     * Pregunta si la persona ya aceptó en google.com/device.
     *
     * @return array{estado:string, refresh_token?:string, email?:?string}  estado: ok | pendiente | lento | denegado | vencido
     */
    public static function consultarCodigo(string $clientId, string $secreto, string $deviceCode, array $urls = []): array
    {
        $urls += self::urlsPorDefecto();
        $r = self::pedido('POST', $urls['token'], [], http_build_query([
            'client_id' => $clientId,
            'client_secret' => $secreto,
            'device_code' => $deviceCode,
            'grant_type' => 'urn:ietf:params:oauth:grant-type:device_code',
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        $j = json_decode($r['cuerpo'], true) ?: [];
        if ($r['codigo'] >= 400 || isset($j['error'])) {
            return ['estado' => match ($j['error'] ?? '') {
                'authorization_pending' => 'pendiente',
                'slow_down' => 'lento',
                'access_denied' => 'denegado',
                'expired_token' => 'vencido',
                default => throw new RuntimeException('Google no aceptó la conexión: '.html_entity_decode((string) ($j['error_description'] ?? $j['error'] ?? 'error '.$r['codigo']), ENT_QUOTES)),
            }];
        }
        // Google deja destildar permisos: sin el de Drive no sirve
        if (isset($j['scope']) && ! str_contains($j['scope'], 'auth/drive.file')) {
            return ['estado' => 'sin_drive'];
        }
        if (empty($j['refresh_token'])) {
            throw new RuntimeException('Google no devolvió un permiso permanente. Quitá el acceso de "Gestión de Clubes" en tu cuenta de Google y volvé a conectar.');
        }

        return ['estado' => 'ok', 'refresh_token' => $j['refresh_token'], 'email' => self::emailDeIdToken($j['id_token'] ?? null)];
    }

    private static function emailDeIdToken(?string $idToken): ?string
    {
        if (! $idToken || count($p = explode('.', $idToken)) !== 3) {
            return null;
        }
        $datos = json_decode(base64_decode(strtr($p[1], '-_', '+/')), true);

        return $datos['email'] ?? null;
    }

    // ---------- Operaciones ----------
    public function crearCarpeta(string $nombre, ?string $padre = null): string
    {
        $meta = ['name' => $nombre, 'mimeType' => 'application/vnd.google-apps.folder'];
        if ($padre) {
            $meta['parents'] = [$padre];
        }
        $r = $this->api('POST', $this->urls['api'].'/files?fields=id', json_encode($meta), ['Content-Type: application/json']);

        return self::json($r, 'No se pudo crear la carpeta en Drive')['id'];
    }

    /** true si el archivo o carpeta existe y no está en la papelera. */
    public function existe(string $id): bool
    {
        $r = $this->api('GET', $this->urls['api'].'/files/'.rawurlencode($id).'?fields=id,trashed');
        if ($r['codigo'] === 404) {
            return false;
        }
        $j = self::json($r, 'No se pudo consultar Drive');

        return empty($j['trashed']);
    }

    /** Sube un archivo (subida reanudable por partes). Devuelve el id en Drive. */
    public function subir(string $ruta, string $nombre, string $carpeta): string
    {
        $tam = filesize($ruta);
        $r = $this->api('POST', $this->urls['upload'].'/files?uploadType=resumable&fields=id',
            json_encode(['name' => $nombre, 'parents' => [$carpeta]]),
            ['Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Type: application/octet-stream', 'X-Upload-Content-Length: '.$tam]);
        if ($r['codigo'] !== 200 || empty($r['cabeceras']['location'])) {
            throw new RuntimeException('Drive no aceptó la subida ('.$r['codigo'].'): '.self::detalle($r));
        }
        $sesion = $r['cabeceras']['location'];

        $h = fopen($ruta, 'rb');
        $desde = 0;
        do {
            $datos = $tam > 0 ? fread($h, self::PEDAZO) : '';
            $hasta = $desde + strlen($datos) - 1;
            $rango = $tam > 0 ? "bytes {$desde}-{$hasta}/{$tam}" : 'bytes */0';
            $r = $this->api('PUT', $sesion, $datos, ['Content-Type: application/octet-stream', 'Content-Range: '.$rango]);
            if ($r['codigo'] === 308) {
                $desde = $hasta + 1;

                continue;
            }
            fclose($h);

            return self::json($r, 'Fallo la subida a Drive')['id'];
        } while ($desde < $tam);
        fclose($h);
        throw new RuntimeException('La subida a Drive no terminó.');
    }

    /** @return array<int, array{id:string, name:string, createdTime:string, size:?string}> */
    public function listar(string $carpeta): array
    {
        $todos = [];
        $pagina = null;
        do {
            $q = http_build_query(array_filter([
                'q' => "'".str_replace("'", "\\'", $carpeta)."' in parents and trashed = false",
                'fields' => 'nextPageToken, files(id, name, createdTime, size)',
                'pageSize' => 1000,
                'orderBy' => 'createdTime desc',
                'pageToken' => $pagina,
            ]));
            $j = self::json($this->api('GET', $this->urls['api'].'/files?'.$q), 'No se pudo listar la carpeta de Drive');
            $todos = array_merge($todos, $j['files'] ?? []);
            $pagina = $j['nextPageToken'] ?? null;
        } while ($pagina);

        return $todos;
    }

    public function borrar(string $id): void
    {
        $r = $this->api('DELETE', $this->urls['api'].'/files/'.rawurlencode($id));
        if (! in_array($r['codigo'], [200, 204, 404], true)) {
            throw new RuntimeException('No se pudo borrar en Drive: '.self::detalle($r));
        }
    }

    public function descargar(string $id, string $destino): void
    {
        $h = fopen($destino, 'wb');
        $r = $this->api('GET', $this->urls['api'].'/files/'.rawurlencode($id).'?alt=media', null, [], $h);
        fclose($h);
        if ($r['codigo'] !== 200) {
            @unlink($destino);
            throw new RuntimeException('No se pudo descargar de Drive ('.$r['codigo'].').');
        }
    }

    // ---------- Internos ----------
    private function token(): string
    {
        if ($this->acceso) {
            return $this->acceso;
        }
        $r = self::pedido('POST', $this->urls['token'], [], http_build_query([
            'client_id' => $this->clientId,
            'client_secret' => $this->secreto,
            'refresh_token' => $this->refreshToken,
            'grant_type' => 'refresh_token',
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        if ($r['codigo'] === 400 || $r['codigo'] === 401) {
            throw new RuntimeException('Google rechazó el permiso guardado (se revocó o venció). Volvé a conectar Google Drive.');
        }

        return $this->acceso = self::json($r, 'No se pudo renovar el acceso a Google')['access_token'];
    }

    private function api(string $metodo, string $url, ?string $cuerpo = null, array $cabeceras = [], $destino = null): array
    {
        $cabeceras[] = 'Authorization: Bearer '.$this->token();
        $r = self::pedido($metodo, $url, [], $cuerpo, $cabeceras, $destino);
        if ($r['codigo'] === 401) { // token vencido en medio de una tarea larga: se renueva una vez
            $this->acceso = null;
            array_pop($cabeceras);
            $cabeceras[] = 'Authorization: Bearer '.$this->token();
            $r = self::pedido($metodo, $url, [], $cuerpo, $cabeceras, $destino);
        }

        return $r;
    }

    private static function pedido(string $metodo, string $url, array $opc, ?string $cuerpo, array $cabeceras, $destino = null): array
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException('Falta la extensión curl de PHP.');
        }
        $intentos = 0;
        do {
            $intentos++;
            $c = curl_init($url);
            $cab = [];
            curl_setopt_array($c, [
                CURLOPT_CUSTOMREQUEST => $metodo,
                CURLOPT_HTTPHEADER => array_merge($cabeceras, ['Expect:']),
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_TIMEOUT => 600,
                CURLOPT_HEADERFUNCTION => function ($ch, $linea) use (&$cab) {
                    if (str_contains($linea, ':')) {
                        [$k, $v] = explode(':', $linea, 2);
                        $cab[strtolower(trim($k))] = trim($v);
                    }

                    return strlen($linea);
                },
            ] + $opc);
            if ($cuerpo !== null) {
                curl_setopt($c, CURLOPT_POSTFIELDS, $cuerpo);
            }
            if ($destino) {
                curl_setopt($c, CURLOPT_FILE, $destino);
            } else {
                curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
            }
            $resp = curl_exec($c);
            $codigo = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            $error = curl_error($c);
            // curl_close() no hace falta desde PHP 8: el recurso se libera solo
            unset($c);
            if ($resp === false && $codigo === 0) {
                if ($intentos < 3) {
                    sleep(2 * $intentos);

                    continue;
                }
                throw new RuntimeException('No hay conexión con Google: '.$error);
            }
            // Reintentos ante errores transitorios de Google
            if (in_array($codigo, [429, 500, 502, 503, 504], true) && $intentos < 3) {
                sleep(2 * $intentos);

                continue;
            }

            return ['codigo' => $codigo, 'cuerpo' => $destino ? '' : (string) $resp, 'cabeceras' => $cab];
        } while (true);
    }

    private static function json(array $r, string $error): array
    {
        $j = json_decode($r['cuerpo'], true);
        if ($r['codigo'] < 200 || $r['codigo'] >= 300 || ! is_array($j)) {
            throw new RuntimeException($error.' ('.$r['codigo'].'): '.self::detalle($r));
        }

        return $j;
    }

    private static function detalle(array $r): string
    {
        $j = json_decode($r['cuerpo'], true);

        $m = html_entity_decode((string) ($j['error']['message'] ?? $j['error_description'] ?? $j['error'] ?? substr($r['cuerpo'], 0, 200)), ENT_QUOTES);
        if (str_contains($m, 'insufficient authentication scopes')) {
            $m .= ' — La cuenta se conectó sin el permiso de Drive. Desconectá, quitá el acceso en myaccount.google.com/connections'
                .' y volvé a conectar tildando "Ver, editar, crear y borrar solo los archivos de Google Drive que uses con esta app".';
        }

        return $m;
    }
}
