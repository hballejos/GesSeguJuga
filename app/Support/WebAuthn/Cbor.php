<?php

namespace App\Support\WebAuthn;

use RuntimeException;

/** Lector CBOR mínimo (RFC 8949) para los datos de WebAuthn. Los textos se devuelven como string y los bytes como Bytes. */
class Cbor
{
    private int $p = 0;

    private function __construct(private string $s) {}

    /** Decodifica el primer elemento. $fin recibe la posición donde terminó (para datos que siguen detrás). */
    public static function decodificar(string $datos, ?int &$fin = null): mixed
    {
        $c = new self($datos);
        $v = $c->leer(0);
        $fin = $c->p;

        return $v;
    }

    private function byte(): int
    {
        if ($this->p >= strlen($this->s)) {
            throw new RuntimeException('CBOR incompleto');
        }

        return ord($this->s[$this->p++]);
    }

    private function bytes(int $n): string
    {
        if ($n < 0 || $this->p + $n > strlen($this->s)) {
            throw new RuntimeException('CBOR incompleto');
        }
        $r = substr($this->s, $this->p, $n);
        $this->p += $n;

        return $r;
    }

    private function largo(int $info): int
    {
        return match (true) {
            $info < 24 => $info,
            $info === 24 => $this->byte(),
            $info === 25 => unpack('n', $this->bytes(2))[1],
            $info === 26 => unpack('N', $this->bytes(4))[1],
            $info === 27 => unpack('J', $this->bytes(8))[1],
            default => throw new RuntimeException('CBOR: largo no soportado'),
        };
    }

    private function leer(int $nivel): mixed
    {
        if ($nivel > 16) {
            throw new RuntimeException('CBOR demasiado anidado');
        }
        $b = $this->byte();
        $tipo = $b >> 5;
        $info = $b & 0x1F;
        switch ($tipo) {
            case 0: return $this->largo($info);
            case 1: return -1 - $this->largo($info);
            case 2: return new Bytes($this->bytes($this->largo($info)));
            case 3: return $this->bytes($this->largo($info));
            case 4:
                $n = $this->largo($info);
                $a = [];
                for ($i = 0; $i < $n; $i++) {
                    $a[] = $this->leer($nivel + 1);
                }

                return $a;
            case 5:
                $n = $this->largo($info);
                $m = [];
                for ($i = 0; $i < $n; $i++) {
                    $k = $this->leer($nivel + 1);
                    if (! is_int($k) && ! is_string($k)) {
                        throw new RuntimeException('CBOR: clave no soportada');
                    }
                    $m[$k] = $this->leer($nivel + 1);
                }

                return $m;
            case 6:
                $this->largo($info);

                return $this->leer($nivel + 1);
            default:
                return match ($info) {
                    20 => false, 21 => true, 22, 23 => null,
                    default => throw new RuntimeException('CBOR: valor no soportado'),
                };
        }
    }
}
