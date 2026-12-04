<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActividadController extends Controller
{
    public function index()
    {
        $actividades = Actividad::with('categorias')->withCount(['inscripciones' => fn ($q) => $q->where('activa', true)])
            ->orderBy('nombre')->get();

        return view('config.actividades', compact('actividades'));
    }

    public function store(Request $request)
    {
        $d = $request->validate(['nombre' => ['required', 'string', 'max:80', 'unique:actividades,nombre']]);
        Actividad::create($d);

        return back()->with('ok', 'Actividad creada.');
    }

    public function update(Request $request, Actividad $actividad)
    {
        $d = $request->validate(['nombre' => ['required', 'string', 'max:80', Rule::unique('actividades', 'nombre')->ignore($actividad->id)]]);
        $d['activa'] = $request->boolean('activa');
        $actividad->update($d);

        return back()->with('ok', 'Actividad actualizada.');
    }

    public function destroy(Actividad $actividad)
    {
        if ($actividad->inscripciones()->exists()) {
            return back()->with('error', 'La actividad tiene jugadores: desactivala en lugar de eliminarla.');
        }
        $actividad->delete();

        return back()->with('ok', 'Actividad eliminada.');
    }

    public function agregarCategoria(Request $request, Actividad $actividad)
    {
        // Permite cargar varias de una vez, una por línea
        $request->validate(['nombres' => ['required', 'string', 'max:5000']]);
        $creadas = 0;
        foreach (preg_split('/\r\n|\r|\n|,/', $request->input('nombres')) as $nombre) {
            $nombre = trim($nombre);
            if ($nombre === '' || mb_strlen($nombre) > 80) {
                continue;
            }
            $cat = $actividad->categorias()->firstOrCreate(['nombre' => $nombre]);
            $creadas += $cat->wasRecentlyCreated ? 1 : 0;
        }

        return back()->with('ok', $creadas.' categoría(s) agregada(s) a '.$actividad->nombre.'.');
    }

    public function actualizarCategoria(Request $request, Categoria $categoria)
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')->where('actividad_id', $categoria->actividad_id)->ignore($categoria->id)],
        ]);
        $d['activa'] = $request->boolean('activa');
        $categoria->update($d);

        return back()->with('ok', 'Categoría actualizada.');
    }

    public function eliminarCategoria(Categoria $categoria)
    {
        if ($categoria->inscripciones()->exists()) {
            return back()->with('error', 'La categoría tiene jugadores: desactivala en lugar de eliminarla.');
        }
        $categoria->delete();

        return back()->with('ok', 'Categoría eliminada.');
    }
}
