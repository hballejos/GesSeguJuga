<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Support\Correo;
use App\Support\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConfiguracionController extends Controller
{
    private const CLAVES = [
        'nombre_club', 'subtitulo', 'direccion_club', 'telefono_club', 'email_club', 'cuit_club',
        'mensaje_recibo', 'mensaje_deuda', 'dias_aviso_poliza', 'dias_plazo_denuncia',
        'paleta', 'color_primario', 'color_lateral',
    ];

    public function index()
    {
        $valores = [];
        foreach (self::CLAVES as $c) {
            $valores[$c] = cfg($c, '');
        }
        $valores['subtitulo'] = $valores['subtitulo'] ?: Marca::SUBTITULO;
        $valores['paleta'] = $valores['paleta'] ?: 'azul';
        foreach (['correo_host', 'correo_puerto', 'correo_seguridad', 'correo_usuario', 'correo_remitente', 'correo_nombre'] as $c) {
            $valores[$c] = cfg($c, '');
        }
        $valores['correo_tiene_clave'] = (bool) cfg('correo_clave');
        $valores['correo_configurado'] = Correo::configurado();

        return view('config.general', [
            'valores' => $valores,
            'paletas' => Marca::PALETAS,
            'colores' => Marca::colores(),
            'logo' => Marca::logoClub(),
        ]);
    }

    public function guardar(Request $request)
    {
        $request->validate([
            'nombre_club' => ['required', 'string', 'max:120'],
            'subtitulo' => ['nullable', 'string', 'max:120'],
            'direccion_club' => ['nullable', 'string', 'max:200'],
            'telefono_club' => ['nullable', 'string', 'max:60'],
            'email_club' => ['nullable', 'email', 'max:120'],
            'cuit_club' => ['nullable', 'string', 'max:20'],
            'mensaje_recibo' => ['required', 'string', 'max:1000'],
            'mensaje_deuda' => ['required', 'string', 'max:1000'],
            'dias_aviso_poliza' => ['required', 'integer', 'min:1', 'max:365'],
            'dias_plazo_denuncia' => ['required', 'integer', 'min:1', 'max:90'],
            'paleta' => ['required', Rule::in(array_merge(array_keys(Marca::PALETAS), ['propia']))],
            'color_primario' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_lateral' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp'],
            'correo_host' => ['nullable', 'string', 'max:120'],
            'correo_puerto' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'correo_seguridad' => ['nullable', Rule::in(['tls', 'ssl'])],
            'correo_usuario' => ['nullable', 'string', 'max:120'],
            'correo_clave' => ['nullable', 'string', 'max:200'],
            'correo_remitente' => ['nullable', 'email', 'max:120'],
            'correo_nombre' => ['nullable', 'string', 'max:120'],
        ], [
            'logo.mimes' => 'El logo tiene que ser una imagen PNG, JPG o WEBP.',
            'logo.extensions' => 'El logo tiene que ser una imagen PNG, JPG o WEBP.',
            'logo.max' => 'El logo no puede pesar más de 2 MB.',
        ]);

        foreach (self::CLAVES as $c) {
            Configuracion::guardar($c, (string) $request->input($c, ''));
        }
        // Correo saliente: la contraseña se guarda cifrada y solo si se escribió una nueva
        foreach (['correo_host', 'correo_puerto', 'correo_seguridad', 'correo_usuario', 'correo_remitente', 'correo_nombre'] as $c) {
            Configuracion::guardar($c, trim((string) $request->input($c, '')));
        }
        if ($request->filled('correo_clave')) {
            Configuracion::guardar('correo_clave', Crypt::encryptString($request->input('correo_clave')));
        }
        if ($request->boolean('correo_quitar_clave')) {
            Configuracion::guardar('correo_clave', '');
        }

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $anterior = cfg('logo_club');
            $ext = strtolower($request->file('logo')->getClientOriginalExtension());
            $ruta = $request->file('logo')->storeAs('marca', 'logo_'.Str::random(8).'.'.$ext, 'local');
            Configuracion::guardar('logo_club', $ruta);
            Configuracion::guardar('logo_version', (string) time());
            if ($anterior && $anterior !== $ruta) {
                Storage::disk('local')->delete($anterior);
            }
        }

        return back()->with('ok', 'Datos del club guardados.');
    }

    /** Manda un correo de prueba al usuario que lo pide. */
    public function probarCorreo(Request $request)
    {
        if (! Correo::configurado()) {
            return back()->with('error', 'Primero completá y guardá los datos del correo.');
        }
        $destino = $request->user()->email;
        try {
            Mail::raw('Este es un correo de prueba de '.Marca::SISTEMA.' ('.Marca::nombreClub().'). Si lo recibiste, el envío de correos funciona.',
                fn ($m) => $m->to($destino)->subject('Prueba de correo – '.Marca::nombreClub()));
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo mandar: '.Str::limit($e->getMessage(), 300));
        }

        return back()->with('ok', "Correo de prueba enviado a {$destino}. Revisá la bandeja de entrada (y la de spam).");
    }

    public function quitarLogo()
    {
        if ($ruta = cfg('logo_club')) {
            Storage::disk('local')->delete($ruta);
        }
        Configuracion::guardar('logo_club', '');

        return back()->with('ok', 'Logo quitado.');
    }
}
