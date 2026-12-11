<?php

namespace App\Http\Controllers;

use App\Models\Aseguradora;
use App\Models\Poliza;
use Illuminate\Http\Request;

/** Pólizas de cada aseguradora: qué actividades cubren y sus PDF. */
class PolizaController extends Controller
{
    public function store(Request $request, Aseguradora $aseguradora)
    {
        $d = $this->validar($request);
        $poliza = $aseguradora->polizas()->create($d + ['activa' => true]);
        $poliza->actividades()->sync($request->input('actividades', []));
        $n = AdjuntoController::guardarArchivos($request, $poliza, 'Póliza');

        return back()->with('ok', 'Póliza "'.$poliza->nombre.'" creada'.($n ? " con {$n} archivo(s)" : '').'.');
    }

    public function update(Request $request, Poliza $poliza)
    {
        $d = $this->validar($request);
        $d['activa'] = $request->boolean('activa');
        $poliza->update($d);
        $poliza->actividades()->sync($request->input('actividades', []));

        return back()->with('ok', 'Póliza actualizada.');
    }

    public function destroy(Poliza $poliza)
    {
        if ($poliza->coberturas()->exists()) {
            return back()->with('error', 'La póliza tiene jugadores asegurados (o que lo estuvieron): desactivala en lugar de eliminarla.');
        }
        $poliza->adjuntos->each->delete();
        $poliza->delete();

        return back()->with('ok', 'Póliza eliminada.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:60'],
            'vigencia_desde' => ['nullable', 'date'],
            'vigencia_hasta' => ['nullable', 'date', 'after_or_equal:vigencia_desde'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'actividades' => ['nullable', 'array'],
            'actividades.*' => ['integer', 'exists:actividades,id'],
            'archivos' => ['nullable', 'array', 'max:10'],
            'archivos.*' => AdjuntoController::REGLAS_ARCHIVO,
        ]);
        unset($d['actividades'], $d['archivos']);

        return $d;
    }
}
