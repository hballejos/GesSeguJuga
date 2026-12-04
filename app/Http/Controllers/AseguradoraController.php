<?php

namespace App\Http\Controllers;

use App\Models\Aseguradora;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AseguradoraController extends Controller
{
    public function index()
    {
        $hoy = now()->toDateString();
        $aseguradoras = Aseguradora::withCount(['polizas as vigentes_count' => fn ($q) => $q->where('desde', '<=', $hoy)->where('hasta', '>=', $hoy)])
            ->orderBy('nombre')->get();

        return view('config.aseguradoras', compact('aseguradoras'));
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
        if ($aseguradora->polizas()->exists()) {
            return back()->with('error', 'Tiene pólizas cargadas: desactivala en lugar de eliminarla.');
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
        ]);
    }
}
