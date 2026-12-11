<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Categoria;
use App\Models\Tarifa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TarifaController extends Controller
{
    public function index()
    {
        $actividades = Actividad::with(['categorias', 'tarifas' => fn ($q) => $q->orderByDesc('vigente_desde'), 'tarifas.categoria'])
            ->orderBy('nombre')->get();

        $actuales = Tarifa::actuales();

        return view('config.tarifas', compact('actividades', 'actuales'));
    }

    /** El mismo valor para varias categorías (y/o el general de varias actividades) de una vez. */
    public function varias(Request $request)
    {
        $d = $request->validate([
            'categorias' => ['nullable', 'array'],
            'categorias.*' => ['integer', 'exists:categorias,id'],
            'generales' => ['nullable', 'array'],
            'generales.*' => ['integer', 'exists:actividades,id'],
            'monto' => ['required', 'numeric', 'min:0'],
            'vigente_desde' => ['required', 'date'],
        ]);
        if (empty($d['categorias']) && empty($d['generales'])) {
            return back()->withInput()->with('error', 'Marcá al menos una categoría o actividad.');
        }
        $n = 0;
        DB::transaction(function () use ($d, &$n) {
            foreach (Categoria::whereIn('id', $d['categorias'] ?? [])->get() as $c) {
                Tarifa::create(['actividad_id' => $c->actividad_id, 'categoria_id' => $c->id, 'monto' => $d['monto'], 'vigente_desde' => $d['vigente_desde']]);
                $n++;
            }
            foreach ($d['generales'] ?? [] as $actId) {
                Tarifa::create(['actividad_id' => $actId, 'monto' => $d['monto'], 'vigente_desde' => $d['vigente_desde']]);
                $n++;
            }
        });

        return back()->with('ok', "Se cargó {$n} valor(es) de ".pesos($d['monto']).' desde '.fecha($d['vigente_desde']).'.');
    }

    /** Aumento por porcentaje: crea tarifas nuevas (las cuotas ya generadas no cambian). */
    public function aumento(Request $request)
    {
        $d = $request->validate([
            'tarifas' => ['required', 'array', 'min:1'],
            'tarifas.*' => ['integer', 'exists:tarifas,id'],
            'porcentaje' => ['required', 'numeric', 'min:-90', 'max:1000'],
            'redondeo' => ['required', Rule::in(['0', '1', '10', '50', '100', '500', '1000'])],
            'vigente_desde' => ['required', 'date'],
        ], ['tarifas.required' => 'Marcá al menos un valor para aumentar.']);

        $n = 0;
        DB::transaction(function () use ($d, &$n) {
            foreach (Tarifa::whereIn('id', $d['tarifas'])->get() as $t) {
                Tarifa::create([
                    'actividad_id' => $t->actividad_id, 'categoria_id' => $t->categoria_id,
                    'edad_desde' => $t->edad_desde, 'edad_hasta' => $t->edad_hasta,
                    'monto' => self::aumentar((float) $t->monto, (float) $d['porcentaje'], (int) $d['redondeo']),
                    'vigente_desde' => $d['vigente_desde'],
                ]);
                $n++;
            }
        });

        return back()->with('ok', "Aumento del {$d['porcentaje']}% aplicado a {$n} valor(es), desde ".fecha($d['vigente_desde']).'.');
    }

    /** Monto con el porcentaje, redondeado hacia arriba al múltiplo pedido (0 = sin redondeo, centavos). */
    public static function aumentar(float $monto, float $porcentaje, int $redondeo): float
    {
        $nuevo = $monto * (1 + $porcentaje / 100);
        if ($redondeo > 0) {
            return (float) (ceil(round($nuevo, 2) / $redondeo) * $redondeo);
        }

        return round($nuevo, 2);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'actividad_id' => ['required', 'exists:actividades,id'],
            'aplica' => ['required', Rule::in(['general', 'categoria', 'edad'])],
            'categoria_id' => ['nullable', 'required_if:aplica,categoria', Rule::exists('categorias', 'id')->where('actividad_id', $request->input('actividad_id'))],
            'edad_desde' => ['nullable', 'required_if:aplica,edad', 'integer', 'min:0', 'max:120'],
            'edad_hasta' => ['nullable', 'required_if:aplica,edad', 'integer', 'min:0', 'max:120', 'gte:edad_desde'],
            'monto' => ['required', 'numeric', 'min:0'],
            'vigente_desde' => ['required', 'date'],
        ]);

        Tarifa::create([
            'actividad_id' => $d['actividad_id'],
            'categoria_id' => $d['aplica'] === 'categoria' ? $d['categoria_id'] : null,
            'edad_desde' => $d['aplica'] === 'edad' ? $d['edad_desde'] : null,
            'edad_hasta' => $d['aplica'] === 'edad' ? $d['edad_hasta'] : null,
            'monto' => $d['monto'],
            'vigente_desde' => $d['vigente_desde'],
        ]);

        return back()->with('ok', 'Tarifa guardada. Se aplica a las cuotas que se generen desde '.fecha($d['vigente_desde'], 'm/Y').'.');
    }

    public function destroy(Tarifa $tarifa)
    {
        $tarifa->delete();

        return back()->with('ok', 'Tarifa eliminada (las cuotas ya generadas no cambian).');
    }
}
