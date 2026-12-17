<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aseguradora extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Seguros';

    public function auditoriaNombre(): string
    {
        return 'la aseguradora '.$this->nombre;
    }

    protected $table = 'aseguradoras';

    /** Formularios de presentación de siniestros que sabe armar el sistema */
    public const FORMATOS = ['sancor' => 'SANCOR Seguros (denuncia de accidentes personales + solicitud de pago)'];

    protected $fillable = ['nombre', 'telefono', 'email', 'contacto', 'notas', 'activa', 'formato', 'no_reintegrables'];

    protected $casts = ['activa' => 'boolean', 'no_reintegrables' => 'array'];

    /** ¿Reintegra este tipo de gasto? */
    public function reintegra(?string $tipo): bool
    {
        return ! $tipo || ! in_array($tipo, (array) $this->no_reintegrables, true);
    }

    public function polizas(): HasMany
    {
        return $this->hasMany(Poliza::class)->orderBy('nombre');
    }

    public function coberturas(): HasMany
    {
        return $this->hasMany(Cobertura::class);
    }
}
