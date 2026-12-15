<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GastoSiniestro extends Model
{
    protected $table = 'gastos_siniestro';

    public const TIPOS = ['Consulta', 'Estudio', 'Medicamentos', 'Kinesiología', 'Cirugía', 'Internación', 'Ortopedia / insumos', 'Traslado', 'Otro'];

    /** Palabras que indican un traslado (para gastos cargados sin tipo) */
    public const PALABRAS_TRASLADO = ['traslad', 'transport', 'remis', 'taxi', 'uber', 'cabify', 'ambulancia', 'combustible', 'nafta', 'pasaje', 'colectivo', 'micro', 'peaje', 'estacionamiento'];

    /** Tipo deducido del concepto cuando no se eligió (por ahora solo detecta traslados). */
    public static function tipoPorConcepto(?string $concepto): ?string
    {
        $c = mb_strtolower((string) $concepto);
        foreach (self::PALABRAS_TRASLADO as $p) {
            if (str_contains($c, $p)) {
                return 'Traslado';
            }
        }

        return null;
    }

    protected $fillable = ['siniestro_id', 'atencion_id', 'fecha', 'tipo', 'concepto', 'proveedor', 'comprobante_numero', 'monto', 'reintegrable'];

    protected $casts = ['fecha' => 'date', 'monto' => 'decimal:2', 'reintegrable' => 'boolean'];

    public function siniestro(): BelongsTo
    {
        return $this->belongsTo(Siniestro::class);
    }

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class);
    }

    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->orderBy('id');
    }
}
