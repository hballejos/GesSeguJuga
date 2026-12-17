<?php

namespace App\Support\WebAuthn;

use RuntimeException;

/**
 * Verificación de llaves de acceso (WebAuthn / passkeys) sin librerías.
 *  - Registro: se guarda la clave pública (PEM) y el id de la credencial. La "attestation" no se verifica
 *    (se pide "none"): alcanza con que el usuario ya esté identificado con su contraseña al registrarla.
 *  - Ingreso: se verifica la firma del dispositivo sobre el desafío, el sitio y que pidió huella/cara/PIN.
 * Algoritmos: ES256 (-7, el de casi todos los celulares) y RS256 (-257, Windows Hello).
 */
class WebAuthn
{
    private const UP = 0x01; // usuario presente

    private const UV = 0x04; // usuario verificado (huella, cara o PIN)

    private const AT = 0x40; // trae credencial

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function desB64u(string $txt): string
    {
        $r = base64_decode(strtr($txt, '-_', '+/').str_repeat('=', (4 - strlen($txt) % 4) % 4), true);
        if ($r === false) {
            throw new RuntimeException('Dato mal codificado.');
        }

        return $r;
    }

    public static function desafio(): string
    {
        return self::b64u(random_bytes(32));
    }

    /** El sitio (rpId) tiene que coincidir con el dominio y usar https (salvo localhost para probar). */
    private static function controlarCliente(string $clientDataJson, string $tipo, string $desafio, string $rpId): void
    {
        $c = json_decode($clientDataJson, true);
        if (! is_array($c) || ($c['type'] ?? '') !== $tipo) {
            throw new RuntimeException('Respuesta del dispositivo no válida.');
        }
        if (! hash_equals($desafio, (string) ($c['challenge'] ?? ''))) {
            throw new RuntimeException('El pedido venció o no corresponde. Probá de nuevo.');
        }
        $origen = parse_url((string) ($c['origin'] ?? ''));
        $host = strtolower($origen['host'] ?? '');
        $local = in_array($host, ['localhost', '127.0.0.1'], true);
        if ($host !== strtolower($rpId) || (($origen['scheme'] ?? '') !== 'https' && ! $local)) {
            throw new RuntimeException('El ingreso con huella solo funciona desde la dirección segura (https) del sistema.');
        }
    }

    /** @return array{rpIdHash:string, flags:int, contador:int, resto:string} */
    private static function leerAuthData(string $ad): array
    {
        if (strlen($ad) < 37) {
            throw new RuntimeException('Datos del dispositivo incompletos.');
        }

        return [
            'rpIdHash' => substr($ad, 0, 32),
            'flags' => ord($ad[32]),
            'contador' => unpack('N', substr($ad, 33, 4))[1],
            'resto' => substr($ad, 37),
        ];
    }

    private static function controlarAuthData(array $a, string $rpId): void
    {
        if (! hash_equals(hash('sha256', $rpId, true), $a['rpIdHash'])) {
            throw new RuntimeException('La llave no corresponde a este sitio.');
        }
        if (! ($a['flags'] & self::UP) || ! ($a['flags'] & self::UV)) {
            throw new RuntimeException('El dispositivo no confirmó la huella, la cara o el PIN.');
        }
    }

    /**
     * Registro: devuelve ['credencial' => base64url, 'clave' => PEM, 'contador' => int].
     */
    public static function registrar(string $clientDataJson, string $attestationObject, string $desafio, string $rpId): array
    {
        self::controlarCliente($clientDataJson, 'webauthn.create', $desafio, $rpId);
        $att = Cbor::decodificar($attestationObject);
        if (! is_array($att) || ! (($att['authData'] ?? null) instanceof Bytes)) {
            throw new RuntimeException('Respuesta del dispositivo no válida.');
        }
        $a = self::leerAuthData($att['authData']->v);
        self::controlarAuthData($a, $rpId);
        if (! ($a['flags'] & self::AT) || strlen($a['resto']) < 18) {
            throw new RuntimeException('El dispositivo no devolvió la llave.');
        }
        $largo = unpack('n', substr($a['resto'], 16, 2))[1];
        $id = substr($a['resto'], 18, $largo);
        if (strlen($id) !== $largo || $largo === 0) {
            throw new RuntimeException('Datos del dispositivo incompletos.');
        }
        $cose = Cbor::decodificar(substr($a['resto'], 18 + $largo));

        return ['credencial' => self::b64u($id), 'clave' => self::coseAPem($cose), 'contador' => $a['contador']];
    }

    /**
     * Ingreso: verifica la firma. Devuelve el contador nuevo.
     * Si el dispositivo lleva contador y no avanzó, puede ser una llave copiada: se rechaza.
     */
    public static function verificarIngreso(string $clientDataJson, string $authData, string $firma, string $desafio, string $rpId, string $pem, int $contadorGuardado): int
    {
        self::controlarCliente($clientDataJson, 'webauthn.get', $desafio, $rpId);
        $a = self::leerAuthData($authData);
        self::controlarAuthData($a, $rpId);
        $ok = openssl_verify($authData.hash('sha256', $clientDataJson, true), $firma, $pem, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            throw new RuntimeException('La firma del dispositivo no es válida.');
        }
        if (($a['contador'] > 0 || $contadorGuardado > 0) && $a['contador'] <= $contadorGuardado) {
            throw new RuntimeException('Esta llave parece copiada (el contador no avanzó). Borrala y registrala de nuevo.');
        }

        return $a['contador'];
    }

    /** Clave COSE → PEM (SubjectPublicKeyInfo). */
    public static function coseAPem(mixed $k): string
    {
        if (! is_array($k)) {
            throw new RuntimeException('Llave no válida.');
        }
        $kty = $k[1] ?? null;
        $alg = $k[3] ?? null;
        if ($kty === 2 && $alg === -7 && ($k[-1] ?? null) === 1 && ($k[-2] ?? null) instanceof Bytes && ($k[-3] ?? null) instanceof Bytes) {
            $x = $k[-2]->v;
            $y = $k[-3]->v;
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Llave no válida.');
            }
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').chr(4).$x.$y;
        } elseif ($kty === 3 && $alg === -257 && ($k[-1] ?? null) instanceof Bytes && ($k[-2] ?? null) instanceof Bytes) {
            $rsa = self::der(0x30, self::entero($k[-1]->v).self::entero($k[-2]->v));
            $algId = self::der(0x30, self::der(0x06, hex2bin('2a864886f70d010101')).self::der(0x05, ''));
            $der = self::der(0x30, $algId.self::der(0x03, "\0".$rsa));
        } else {
            throw new RuntimeException('Este dispositivo usa un tipo de llave que el sistema no admite.');
        }
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
        if (! openssl_pkey_get_public($pem)) {
            throw new RuntimeException('Llave no válida.');
        }

        return $pem;
    }

    private static function entero(string $b): string
    {
        $b = ltrim($b, "\0");
        if ($b === '' || ord($b[0]) & 0x80) {
            $b = "\0".$b;
        }

        return self::der(0x02, $b);
    }

    private static function der(int $tag, string $v): string
    {
        $n = strlen($v);
        if ($n < 0x80) {
            $l = chr($n);
        } else {
            $l = ltrim(pack('N', $n), "\0");
            $l = chr(0x80 | strlen($l)).$l;
        }

        return chr($tag).$l.$v;
    }
}
