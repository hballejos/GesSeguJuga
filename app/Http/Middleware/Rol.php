<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso en rutas: ->middleware('rol:admin') o ->middleware('rol:admin,administrativo')
 */
class Rol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->activo) {
            Auth::logout();

            return redirect()->route('login')->with('error', 'Tu usuario no está activo.');
        }

        if (! in_array($user->rol, $roles, true)) {
            if ($user->rol === 'consulta') {
                return redirect()->route('consulta');
            }
            abort(403, 'No tenés permiso para esta sección.');
        }

        return $next($request);
    }
}
