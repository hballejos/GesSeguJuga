<?php

use App\Models\GastoSiniestro;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gastos ya cargados sin tipo que son traslados (transporte, remis, taxi, combustible...):
 * pasan a tipo Traslado y, si la aseguradora no reintegra traslados (o el siniestro no tiene aseguradora), a no reintegrables.
 */
return new class extends Migration
{
    public function up(): void
    {
        $gastos = DB::table('gastos_siniestro as g')
            ->join('siniestros as s', 's.id', '=', 'g.siniestro_id')
            ->leftJoin('aseguradoras as a', 'a.id', '=', 's.aseguradora_id')
            ->whereNull('g.tipo')
            ->get(['g.id', 'g.concepto', 'a.no_reintegrables']);
        foreach ($gastos as $g) {
            if (GastoSiniestro::tipoPorConcepto($g->concepto) !== 'Traslado') {
                continue;
            }
            $noReintegra = $g->no_reintegrables === null || in_array('Traslado', (array) json_decode($g->no_reintegrables, true), true);
            DB::table('gastos_siniestro')->where('id', $g->id)->update(['tipo' => 'Traslado', 'reintegrable' => ! $noReintegra]);
        }
    }

    public function down(): void
    {
    }
};
