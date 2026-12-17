<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Support\CertificadosCbu;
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
        // Para los formularios de la aseguradora (tomador) y el reintegro
        'razon_social_club', 'club_calle', 'club_numero', 'club_piso', 'club_dto', 'club_cp', 'club_localidad', 'club_provincia',
        'banco_nombre', 'banco_cbu', 'banco_titular', 'banco_cuit',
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
        $valores['cbu_certificados'] = CertificadosCbu::lista();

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
            'razon_social_club' => ['nullable', 'string', 'max:160'],
            'club_calle' => ['nullable', 'string', 'max:120'],
            'club_numero' => ['nullable', 'string', 'max:10'],
            'club_piso' => ['nullable', 'string', 'max:10'],
            'club_dto' => ['nullable', 'string', 'max:10'],
            'club_cp' => ['nullable', 'string', 'max:10'],
            'club_localidad' => ['nullable', 'string', 'max:80'],
            'club_provincia' => ['nullable', 'string', 'max:60'],
            'banco_nombre' => ['nullable', 'string', 'max:80'],
            'banco_cbu' => ['nullable', 'regex:/^[0-9 .\-]{22,32}$/'],
            'banco_titular' => ['nullable', 'string', 'max:160'],
            'banco_cuit' => ['nullable', 'string', 'max:20'],
            'comprobante_cbu' => ['nullable', 'array', 'max:10'],
            'comprobante_cbu.*' => ['file', 'max:8192', 'extensions:pdf,jpg,jpeg,png', 'mimes:pdf,jpg,jpeg,png'],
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
            'banco_cbu.regex' => 'El CBU tiene 22 números.',
            'comprobante_cbu.*.extensions' => 'El certificado de CBU tiene que ser PDF o una foto (JPG/PNG).',
            'comprobante_cbu.*.max' => 'Cada certificado de CBU puede pesar hasta 8 MB.',
        ]);
        if ($request->filled('banco_cbu')) {
            $request->merge(['banco_cbu' => preg_replace('/\D/', '', $request->input('banco_cbu'))]);
            if (! cbu_valido($request->input('banco_cbu'))) {
                return back()->withInput()->withErrors(['banco_cbu' => 'El CBU no es válido: tiene que tener 22 números y sus dígitos verificadores tienen que coincidir. Copialo del certificado del banco.']);
            }
        }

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

        // Certificados de CBU firmados por el tesorero (uno o varios; van en cada pedido de reintegro)
        foreach ((array) $request->file('comprobante_cbu', []) as $archivo) {
            if ($archivo && $archivo->isValid()) {
                $ext = strtolower($archivo->getClientOriginalExtension());
                $ruta = $archivo->storeAs('marca', 'certificado_cbu_'.Str::random(8).'.'.$ext, 'local');
                CertificadosCbu::agregar($ruta, Str::limit($archivo->getClientOriginalName(), 120, ''));
            }
        }

        return back()->with('ok', 'Datos del club guardados.');
    }

    public function verComprobanteCbu(int $n)
    {
        $c = CertificadosCbu::lista()[$n] ?? abort(404);

        return Storage::disk('local')->response($c['ruta'], $c['nombre']);
    }

    public function quitarComprobanteCbu(int $n)
    {
        CertificadosCbu::quitar($n);

        return back()->with('ok', 'Certificado de CBU quitado.');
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
