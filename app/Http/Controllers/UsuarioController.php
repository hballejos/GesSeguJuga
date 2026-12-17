<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use App\Models\User;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Usuarios. Solo un Administrador puede crear o tocar administradores y asignar ese perfil
 * (así nadie se da más permisos de los que tiene).
 */
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        return view('config.usuarios', [
            'usuarios' => User::with('perfil')->withCount('passkeys')->orderByDesc('activo')->orderBy('name')->get(),
            'perfiles' => Perfil::withCount('usuarios')->orderByDesc('sistema')->orderBy('nombre')->get(),
            'modulos' => Permisos::MODULOS,
            'soyAdmin' => $request->user()->esAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'rol' => ['required', Rule::exists('perfiles', 'clave')],
            'password' => ['required', Password::min(8)],
        ]);
        if ($datos['rol'] === 'admin' && ! $request->user()->esAdmin()) {
            return back()->withInput()->with('error', 'Solo un Administrador puede crear otro Administrador.');
        }
        User::create($datos + ['activo' => true, 'debe_cambiar_clave' => $request->boolean('temporal')]);

        return back()->with('ok', 'Usuario creado.');
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => ['required', Rule::exists('perfiles', 'clave')],
            'password' => ['nullable', Password::min(8)],
        ]);
        $datos['activo'] = $request->boolean('activo');

        if (($usuario->esAdmin() || $datos['rol'] === 'admin') && ! $request->user()->esAdmin()) {
            return back()->with('error', 'Solo un Administrador puede modificar administradores o asignar ese perfil.');
        }
        if ($usuario->id === $request->user()->id && ($datos['rol'] !== $usuario->rol || ! $datos['activo'])) {
            return back()->with('error', 'No podés cambiarte el perfil ni desactivarte a vos mismo.');
        }
        if ($usuario->esAdmin() && ($datos['rol'] !== 'admin' || ! $datos['activo'])
            && User::where('rol', 'admin')->where('activo', true)->whereKeyNot($usuario->id)->doesntExist()) {
            return back()->with('error', 'Tiene que quedar al menos un Administrador activo.');
        }
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $usuario->update($datos);

        return back()->with('ok', 'Usuario actualizado.');
    }

    /** Pone una contraseña temporal (se muestra una sola vez) y obliga a cambiarla al entrar. */
    public function blanquear(Request $request, User $usuario)
    {
        if ($usuario->esAdmin() && ! $request->user()->esAdmin()) {
            return back()->with('error', 'Solo un Administrador puede blanquear la contraseña de un Administrador.');
        }
        $temporal = Str::lower(Str::random(4)).'-'.random_int(1000, 9999).'-'.Str::lower(Str::random(4));
        $usuario->forceFill(['password' => $temporal, 'debe_cambiar_clave' => true, 'remember_token' => Str::random(60)])->save();

        return back()->with('clave_temporal', ['usuario' => $usuario->name, 'email' => $usuario->email, 'clave' => $temporal]);
    }

    public function miClave()
    {
        return view('config.mi-clave');
    }

    public function guardarMiClave(Request $request)
    {
        $request->validate([
            'actual' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:actual'],
        ], ['password.different' => 'La contraseña nueva tiene que ser distinta de la actual.']);
        $user = $request->user();
        if (! Hash::check($request->input('actual'), $user->password)) {
            return back()->withErrors(['actual' => 'La contraseña actual no es correcta.']);
        }
        $user->forceFill(['password' => $request->input('password'), 'debe_cambiar_clave' => false])->save();

        return redirect()->to($user->paginaInicial())->with('ok', 'Contraseña actualizada.');
    }
}
