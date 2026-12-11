<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso en rutas: ->middleware('permiso:jugadores.ver') o, si alcanza con uno de varios, 'permiso:jugadores.ver|siniestros.ver'
 */
class Permiso
{
    public function handle(Request $request, Closure $next, string $permisos): Response
    {
        $user = $request->user();

        if (! $user || ! $user->activo) {
            Auth::logout();

            return redirect()->route('login')->with('error', 'Tu usuario no está activo.');
        }

        // Contraseña temporal (blanqueada por el administrador): primero tiene que elegir una nueva
        if ($user->debe_cambiar_clave) {
            return redirect()->route('mi-clave')->with('aviso', 'Tenés una contraseña temporal: elegí una nueva para seguir.');
        }

        if (! $user->puedeAlguno(explode('|', $permisos))) {
            // Si entró a una pantalla que no tiene (por ejemplo el inicio), lo lleva a la suya
            if ($request->isMethod('GET') && $request->routeIs('inicio')) {
                return redirect()->to($user->paginaInicial());
            }
            abort(403, 'Tu perfil no tiene permiso para esta sección.');
        }

        return $next($request);
    }
}
