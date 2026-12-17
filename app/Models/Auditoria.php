<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de auditoría: solo se agrega, nunca se modifica ni se borra desde el sistema. */
class Auditoria extends Model
{
    protected $table = 'auditoria';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'usuario', 'accion', 'modulo', 'modelo_type', 'modelo_id', 'jugador_id', 'descripcion', 'cambios', 'ip', 'agente'];

    protected $casts = ['cambios' => 'array', 'created_at' => 'datetime'];

    public const ACCIONES = [
        'crear' => 'Alta', 'modificar' => 'Modificación', 'eliminar' => 'Eliminación',
        'ingreso' => 'Ingreso al sistema', 'ingreso_fallido' => 'Ingreso fallido', 'salida' => 'Salida',
        'alta_periodo' => 'Alta en el período', 'baja_periodo' => 'Pase a históricos',
        'cobro' => 'Cobro', 'anulacion' => 'Anulación', 'seguro' => 'Seguro',
        'descarga' => 'Descarga', 'exportacion' => 'Exportación', 'importacion' => 'Importación',
        'respaldo' => 'Copia de seguridad', 'restauracion' => 'Restauración', 'limpieza' => 'Limpieza de datos',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function save(array $options = []): bool
    {
        // Solo altas: un registro existente no se cambia
        return $this->exists ? false : parent::save($options);
    }

    public function delete(): ?bool
    {
        return false;
    }

    public function accionNombre(): string
    {
        return self::ACCIONES[$this->accion] ?? ucfirst($this->accion);
    }
}
