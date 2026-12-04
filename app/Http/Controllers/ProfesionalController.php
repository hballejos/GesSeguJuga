<?php

namespace App\Http\Controllers;

use App\Models\Profesional;
use Illuminate\Http\Request;

class ProfesionalController extends Controller
{
    public function index(Request $request)
    {
        $profesionales = Profesional::withCount('atenciones')
            ->when($request->filled('especialidad'), fn ($q) => $q->where('especialidad', $request->query('especialidad')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.trim($request->query('q')).'%';
                $q->where(fn ($w) => $w->where('apellido', 'like', $t)->orWhere('nombre', 'like', $t)
                    ->orWhere('lugar_atencion', 'like', $t)->orWhere('matricula', 'like', $t));
            })
            ->when($request->query('estado', 'activos') === 'activos', fn ($q) => $q->where('activo', true))
            ->orderBy('especialidad')->orderBy('apellido')->orderBy('nombre')
            ->get();

        $especialidades = collect(Profesional::ESPECIALIDADES)
            ->merge(Profesional::distinct()->pluck('especialidad'))->unique()->sort()->values();

        return view('profesionales.index', compact('profesionales', 'especialidades'));
    }

    public function store(Request $request)
    {
        Profesional::create($this->validar($request) + ['activo' => true]);

        return back()->with('ok', 'Profesional agregado.');
    }

    public function update(Request $request, Profesional $profesional)
    {
        $d = $this->validar($request);
        $d['activo'] = $request->boolean('activo');
        $profesional->update($d);

        return back()->with('ok', 'Profesional actualizado.');
    }

    public function destroy(Profesional $profesional)
    {
        if ($profesional->atenciones()->exists()) {
            return back()->with('error', 'El profesional tiene atenciones registradas: desactivalo en lugar de eliminarlo.');
        }
        $profesional->delete();

        return back()->with('ok', 'Profesional eliminado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'apellido' => ['required', 'string', 'max:80'],
            'nombre' => ['nullable', 'string', 'max:80'],
            'especialidad' => ['required', 'string', 'max:60'],
            'matricula' => ['nullable', 'string', 'max:40'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'lugar_atencion' => ['nullable', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
