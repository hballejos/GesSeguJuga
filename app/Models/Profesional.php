<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profesional extends Model
{
    use \App\Models\Concerns\Auditable;

    public const AUDITORIA_MODULO = 'Siniestros';

    public function auditoriaNombre(): string
    {
        return 'al profesional '.$this->apellido.', '.$this->nombre;
    }

    protected $table = 'profesionales';

    public const ESPECIALIDADES = [
        'Médico clínico', 'Médico deportólogo', 'Traumatólogo', 'Kinesiólogo', 'Fisioterapeuta',
        'Pediatra', 'Cardiólogo', 'Odontólogo', 'Nutricionista', 'Psicólogo',
        'Centro de diagnóstico', 'Guardia / clínica', 'Otro',
    ];

    protected $fillable = ['apellido', 'nombre', 'especialidad', 'matricula', 'telefono', 'email', 'lugar_atencion', 'notas', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->apellido.($this->nombre ? ', '.$this->nombre : ''));
    }

    /** "Pérez, Juan (Kinesiólogo)" */
    public function etiqueta(): string
    {
        return $this->nombre_completo.' ('.$this->especialidad.')';
    }
}
