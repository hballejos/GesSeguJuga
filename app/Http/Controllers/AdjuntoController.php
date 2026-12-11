<?php

namespace App\Http\Controllers;

use App\Models\Adjunto;
use App\Models\Atencion;
use App\Models\GastoSiniestro;
use App\Models\Jugador;
use App\Models\Pago;
use App\Models\Poliza;
use App\Models\Siniestro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Los archivos se guardan en storage/app/private (fuera de la carpeta pública)
 * y solo se pueden ver con usuario admin o administrativo.
 */
class AdjuntoController extends Controller
{
    public const REGLAS_ARCHIVO = ['file', 'max:20480', 'extensions:jpg,jpeg,png,webp,gif,heic,pdf,doc,docx,xls,xlsx,txt'];

    public static function guardarArchivos(Request $request, Model $modelo, ?string $tipoDocumento = null): int
    {
        $n = 0;
        foreach ((array) $request->file('archivos', []) as $archivo) {
            if (! $archivo || ! $archivo->isValid()) {
                continue;
            }
            $ext = strtolower($archivo->getClientOriginalExtension() ?: 'bin');
            $ruta = $archivo->storeAs('adjuntos/'.now()->format('Y/m'), Str::random(32).'.'.$ext, 'local');

            $modelo->adjuntos()->create([
                'tipo_documento' => $tipoDocumento ?: null,
                'nombre_original' => Str::limit($archivo->getClientOriginalName(), 190, ''),
                'ruta' => $ruta,
                'mime' => $archivo->getMimeType(),
                'tamano' => $archivo->getSize(),
                'user_id' => $request->user()?->id,
            ]);
            $n++;
        }

        return $n;
    }

    /** 0 = ver, 1 = subir, 2 = eliminar */
    private function autorizar(Request $request, string $tipo, int $accion): void
    {
        abort_unless($request->user()->puedeAlguno(Adjunto::permisos($tipo, $accion)), 403, 'Tu perfil no tiene permiso para estos archivos.');
    }

    public function store(Request $request, string $tipo, int $id)
    {
        $this->autorizar($request, $tipo, 1);
        $request->validate([
            'archivos' => ['required', 'array', 'max:20'],
            'archivos.*' => self::REGLAS_ARCHIVO,
            'tipo_documento' => ['nullable', 'string', 'max:40'],
        ], ['archivos.required' => 'Elegí al menos un archivo.']);

        $modelo = match ($tipo) {
            'siniestro' => Siniestro::findOrFail($id),
            'atencion' => Atencion::findOrFail($id),
            'gasto' => GastoSiniestro::findOrFail($id),
            'pago' => Pago::findOrFail($id),
            'poliza' => Poliza::findOrFail($id),
            'jugador' => Jugador::findOrFail($id),
        };
        $n = self::guardarArchivos($request, $modelo, $request->input('tipo_documento'));

        return back()->with('ok', $n.' archivo(s) adjuntado(s).');
    }

    public function ver(Request $request, Adjunto $adjunto)
    {
        $this->autorizar($request, $adjunto->adjuntable_type, 0);
        $disco = Storage::disk('local');
        abort_unless($disco->exists($adjunto->ruta), 404, 'El archivo no se encuentra en el servidor.');

        return response()->file($disco->path($adjunto->ruta), [
            'Content-Type' => $adjunto->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes(Str::ascii($adjunto->nombre_original)).'"',
        ]);
    }

    public function descargar(Request $request, Adjunto $adjunto)
    {
        $this->autorizar($request, $adjunto->adjuntable_type, 0);
        $disco = Storage::disk('local');
        abort_unless($disco->exists($adjunto->ruta), 404, 'El archivo no se encuentra en el servidor.');

        return response()->download($disco->path($adjunto->ruta), Str::ascii($adjunto->nombre_original));
    }

    public function destroy(Request $request, Adjunto $adjunto)
    {
        $this->autorizar($request, $adjunto->adjuntable_type, 2);
        $adjunto->delete();

        return back()->with('ok', 'Archivo eliminado.');
    }
}
