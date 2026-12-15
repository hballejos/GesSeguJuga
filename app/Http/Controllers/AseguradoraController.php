<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Aseguradora;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AseguradoraController extends Controller
{
    public function index()
    {
        $hoy = now()->toDateString();
        $aseguradoras = Aseguradora::with([
            'polizas' => fn ($p) => $p->withCount(['coberturas as asegurados_count' => fn ($c) => $c->where(fn ($b) => $b->whereNull('baja')->orWhere('baja', '>', $hoy))]),
            'polizas.actividades',
            'polizas.adjuntos',
        ])->orderBy('nombre')->get();
        $actividades = Actividad::where('activa', true)->orderBy('nombre')->get();

        return view('config.aseguradoras', compact('aseguradoras', 'actividades'));
    }

    public function store(Request $request)
    {
        Aseguradora::create($this->validar($request));

        return back()->with('ok', 'Aseguradora creada.');
    }

    public function update(Request $request, Aseguradora $aseguradora)
    {
        $d = $this->validar($request, $aseguradora);
        $d['activa'] = $request->boolean('activa');
        $aseguradora->update($d);

        return back()->with('ok', 'Aseguradora actualizada.');
    }

    public function destroy(Aseguradora $aseguradora)
    {
        if ($aseguradora->polizas()->exists() || $aseguradora->coberturas()->exists()) {
            return back()->with('error', 'Tiene pólizas o asegurados cargados: desactivala en lugar de eliminarla.');
        }
        $aseguradora->delete();

        return back()->with('ok', 'Aseguradora eliminada.');
    }

    private function validar(Request $request, ?Aseguradora $a = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('aseguradoras', 'nombre')->ignore($a?->id)],
            'telefono' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'contacto' => ['nullable', 'string', 'max:120'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'formato' => ['nullable', Rule::in(array_keys(Aseguradora::FORMATOS))],
            'no_reintegrables' => ['nullable', 'array'],
            'no_reintegrables.*' => [Rule::in(\App\Models\GastoSiniestro::TIPOS)],
        ]) + ['no_reintegrables' => []];
    }
}
