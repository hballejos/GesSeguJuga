<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    private const CLAVES = [
        'nombre_club', 'direccion_club', 'telefono_club', 'mensaje_recibo', 'mensaje_deuda',
        'dias_aviso_poliza', 'dias_plazo_denuncia',
    ];

    public function index()
    {
        $valores = [];
        foreach (self::CLAVES as $c) {
            $valores[$c] = cfg($c, '');
        }

        return view('config.general', compact('valores'));
    }

    public function guardar(Request $request)
    {
        $request->validate([
            'nombre_club' => ['required', 'string', 'max:120'],
            'direccion_club' => ['nullable', 'string', 'max:200'],
            'telefono_club' => ['nullable', 'string', 'max:60'],
            'mensaje_recibo' => ['required', 'string', 'max:1000'],
            'mensaje_deuda' => ['required', 'string', 'max:1000'],
            'dias_aviso_poliza' => ['required', 'integer', 'min:1', 'max:365'],
            'dias_plazo_denuncia' => ['required', 'integer', 'min:1', 'max:90'],
        ]);
        foreach (self::CLAVES as $c) {
            Configuracion::guardar($c, (string) $request->input($c, ''));
        }

        return back()->with('ok', 'Configuración guardada.');
    }
}
