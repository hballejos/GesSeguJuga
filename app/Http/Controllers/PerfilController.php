<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Perfiles y sus permisos. Solo un Administrador los puede crear o cambiar; el perfil Administrador no se edita. */
class PerfilController extends Controller
{
    public function store(Request $request)
    {
        $this->soloAdmin($request);
        $d = $this->validar($request);
        $base = Str::limit(Str::slug($d['nombre'], '_'), 16, '') ?: 'perfil';
        $clave = $base;
        for ($i = 2; Perfil::where('clave', $clave)->exists(); $i++) {
            $clave = Str::limit($base, 14, '').'_'.$i;
        }
        Perfil::create(['clave' => $clave, 'nombre' => $d['nombre'], 'permisos' => $d['permisos'], 'sistema' => false]);

        return back()->with('ok', 'Perfil "'.$d['nombre'].'" creado. Ya se puede asignar a los usuarios.');
    }

    public function update(Request $request, Perfil $perfil)
    {
        $this->soloAdmin($request);
        if ($perfil->esAdmin()) {
            return back()->with('error', 'El perfil Administrador tiene siempre todos los permisos y no se modifica.');
        }
        $d = $this->validar($request, $perfil);
        $perfil->update(['nombre' => $d['nombre'], 'permisos' => $d['permisos']]);

        return back()->with('ok', 'Perfil "'.$perfil->nombre.'" actualizado. Los cambios valen desde la próxima pantalla que abran sus usuarios.');
    }

    public function destroy(Request $request, Perfil $perfil)
    {
        $this->soloAdmin($request);
        if ($perfil->sistema) {
            return back()->with('error', 'Los perfiles originales no se eliminan (se pueden cambiar sus permisos).');
        }
        if ($perfil->usuarios()->exists()) {
            return back()->with('error', 'Hay usuarios con este perfil: primero cambiales el perfil.');
        }
        $perfil->delete();

        return back()->with('ok', 'Perfil eliminado.');
    }

    private function validar(Request $request, ?Perfil $perfil = null): array
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique('perfiles', 'nombre')->ignore($perfil?->id)],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', Rule::in(array_keys(Permisos::todos()))],
        ]);
        $d['permisos'] = array_values(array_unique($d['permisos'] ?? []));

        return $d;
    }

    private function soloAdmin(Request $request): void
    {
        abort_unless($request->user()->esAdmin(), 403, 'Solo un Administrador puede cambiar los perfiles.');
    }
}
