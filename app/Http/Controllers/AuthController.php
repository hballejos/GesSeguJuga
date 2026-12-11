<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($datos + ['activo' => true], $request->boolean('recordar'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Usuario o contraseña incorrectos, o usuario inactivo.']);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        if ($user->debe_cambiar_clave) {
            return redirect()->route('mi-clave')->with('aviso', 'Tenés una contraseña temporal: elegí una nueva para seguir.');
        }

        return redirect()->intended($user->paginaInicial());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
