<?php

namespace App\Support\WebAuthn;

/** Cadena de bytes de CBOR (para distinguirla de un texto). */
final class Bytes
{
    public function __construct(public readonly string $v) {}
}
