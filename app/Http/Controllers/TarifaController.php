<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Tarifa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TarifaController extends Controller
{
    public function index()
    {
        $actividades = Actividad::with(['categorias', 'tarifas' => fn ($q) => $q->orderByDesc('vigente_desde'), 'tarifas.categoria'])
            ->orderBy('nombre')->get();

        return view('config.tarifas', compact('actividades'));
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
