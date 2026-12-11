<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Correo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaClave;

/** "Olvidé mi contraseña": link por email para elegir una nueva. */
class ClaveController extends Controller
{
    public function pedir()
    {
        return view('auth.olvide', ['correo' => Correo::configurado()]);
    }

    public function enviar(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        if (! Correo::configurado()) {
            return back()->with('error', 'El envío de correos no está configurado. Pedile al administrador del sistema que te blanquee la contraseña.');
        }
        // Mismo mensaje exista o no el usuario (para no revelar qué emails están registrados)
        if (User::where('email', $request->input('email'))->where('activo', true)->exists()) {
            try {
                Password::broker()->sendResetLink($request->only('email'));
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', 'No se pudo enviar el correo. Pedile al administrador que te blanquee la contraseña.');
            }
        }

        return back()->with('ok', 'Si el email está registrado, te llegó un correo con un link para elegir una contraseña nueva (mirá también en spam).');
    }

    public function formulario(Request $request, string $token)
    {
        return view('auth.restablecer', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function restablecer(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaClave::min(8)],
        ]);

        $estado = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'debe_cambiar_clave' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        return $estado === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Listo: ya podés entrar con tu contraseña nueva.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'El link no es válido o ya venció. Pedí uno nuevo.']);
    }
}
