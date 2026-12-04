<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('config.usuarios', ['usuarios' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', Password::min(8)],
        ]);
        User::create($datos + ['activo' => true]);

        return back()->with('ok', 'Usuario creado.');
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', Password::min(8)],
        ]);
        $datos['activo'] = $request->boolean('activo');

        if ($usuario->id === $request->user()->id && ($datos['rol'] !== 'admin' || ! $datos['activo'])) {
            return back()->with('error', 'No podés quitarte el perfil de administrador ni desactivarte a vos mismo.');
        }
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $usuario->update($datos);

        return back()->with('ok', 'Usuario actualizado.');
    }

    public function miClave()
    {
        return view('config.mi-clave');
    }

    public function guardarMiClave(Request $request)
    {
        $request->validate([
            'actual' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = $request->user();
        if (! Hash::check($request->input('actual'), $user->password)) {
            return back()->withErrors(['actual' => 'La contraseña actual no es correcta.']);
        }
        $user->update(['password' => $request->input('password')]);

        return back()->with('ok', 'Contraseña actualizada.');
    }
}
