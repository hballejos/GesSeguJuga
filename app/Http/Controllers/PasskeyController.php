<?php

namespace App\Http\Controllers;

use App\Models\Passkey;
use App\Models\User;
use App\Support\Auditor;
use App\Support\WebAuthn\WebAuthn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ingreso con huella (o cara / PIN) del celular o la PC.
 * Cada usuario registra su dispositivo desde "Mi contraseña" (ya identificado con su contraseña);
 * después, en la pantalla de ingreso, toca "Ingresar con huella".
 */
class PasskeyController extends Controller
{
    private const VENCE = 300; // segundos para responder

    private function rpId(Request $request): string
    {
        return $request->getHost();
    }

    // ---------- Registrar un dispositivo (usuario identificado) ----------
    public function opcionesRegistro(Request $request)
    {
        $u = $request->user();
        $desafio = WebAuthn::desafio();
        $request->session()->put('webauthn_registro', ['desafio' => $desafio, 'hasta' => time() + self::VENCE]);

        return response()->json([
            'challenge' => $desafio,
            'rp' => ['id' => $this->rpId($request), 'name' => \App\Support\Marca::nombreClub()],
            'user' => ['id' => WebAuthn::b64u('u'.$u->id), 'name' => $u->email, 'displayName' => $u->name],
            'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
            'timeout' => self::VENCE * 1000,
            'attestation' => 'none',
            'authenticatorSelection' => ['residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'required'],
            'excludeCredentials' => $u->passkeys()->pluck('credencial')->map(fn ($c) => ['type' => 'public-key', 'id' => $c])->values(),
        ]);
    }

    public function registrar(Request $request)
    {
        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'clientDataJSON' => ['required', 'string', 'max:4000'],
            'attestationObject' => ['required', 'string', 'max:20000'],
        ]);
        $sesion = $request->session()->pull('webauthn_registro');
        try {
            if (! $sesion || $sesion['hasta'] < time()) {
                throw new \RuntimeException('El pedido venció. Probá de nuevo.');
            }
            $r = WebAuthn::registrar(WebAuthn::desB64u($d['clientDataJSON']), WebAuthn::desB64u($d['attestationObject']), $sesion['desafio'], $this->rpId($request));
            if (Passkey::where('credencial', $r['credencial'])->exists()) {
                throw new \RuntimeException('Ese dispositivo ya está registrado.');
            }
            $request->user()->passkeys()->create([
                'nombre' => trim($d['nombre']),
                'credencial' => $r['credencial'],
                'clave_publica' => $r['clave'],
                'contador' => $r['contador'],
                'dispositivo' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    public function quitar(Request $request, Passkey $passkey)
    {
        abort_unless($passkey->user_id === $request->user()->id, 403);
        $passkey->delete();

        return back()->with('ok', 'Se quitó el ingreso con huella de "'.$passkey->nombre.'".');
    }

    /** Administración de usuarios: quitar todos los dispositivos de un usuario (por ejemplo si perdió el celular). */
    public function quitarDeUsuario(Request $request, User $usuario)
    {
        if ($usuario->esAdmin() && ! $request->user()->esAdmin()) {
            return back()->with('error', 'Solo un Administrador puede tocar los accesos de un Administrador.');
        }
        $n = 0;
        foreach ($usuario->passkeys as $p) {
            $p->delete();
            $n++;
        }

        return back()->with('ok', "Se quitaron {$n} dispositivo(s) de ingreso con huella de {$usuario->name}.");
    }

    // ---------- Ingresar (sin sesión) ----------
    public function opcionesIngreso(Request $request)
    {
        $desafio = WebAuthn::desafio();
        $request->session()->put('webauthn_ingreso', ['desafio' => $desafio, 'hasta' => time() + self::VENCE]);

        return response()->json([
            'challenge' => $desafio,
            'rpId' => $this->rpId($request),
            'timeout' => self::VENCE * 1000,
            'userVerification' => 'required',
            'allowCredentials' => [],
        ]);
    }

    public function ingresar(Request $request)
    {
        $d = $request->validate([
            'id' => ['required', 'string', 'max:255'],
            'clientDataJSON' => ['required', 'string', 'max:4000'],
            'authenticatorData' => ['required', 'string', 'max:4000'],
            'signature' => ['required', 'string', 'max:2000'],
            'userHandle' => ['nullable', 'string', 'max:255'],
        ]);
        $sesion = $request->session()->pull('webauthn_ingreso');
        $p = Passkey::with('user')->where('credencial', $d['id'])->first();
        try {
            if (! $sesion || $sesion['hasta'] < time()) {
                throw new \RuntimeException('El pedido venció. Probá de nuevo.');
            }
            if (! $p) {
                throw new \RuntimeException('Este dispositivo no está registrado (o se quitó). Ingresá con tu contraseña y registralo en "Mi contraseña".');
            }
            if (! empty($d['userHandle']) && ! hash_equals(WebAuthn::b64u('u'.$p->user_id), $d['userHandle'])) {
                throw new \RuntimeException('El dispositivo no corresponde al usuario.');
            }
            $contador = WebAuthn::verificarIngreso(
                WebAuthn::desB64u($d['clientDataJSON']), WebAuthn::desB64u($d['authenticatorData']), WebAuthn::desB64u($d['signature']),
                $sesion['desafio'], $this->rpId($request), $p->clave_publica, (int) $p->contador
            );
            if (! $p->user || ! $p->user->activo) {
                throw new \RuntimeException('El usuario está inactivo.');
            }
        } catch (Throwable $e) {
            Auditor::registrar('ingreso_fallido', 'Sistema', 'Intento de ingreso con huella fallido'.($p ? ' ("'.$p->nombre.'" de '.$p->user?->name.')' : '').': '.$e->getMessage());

            return response()->json(['error' => $e->getMessage()], 422);
        }

        $p->forceFill(['contador' => $contador, 'ultimo_uso' => now()])->save();
        $request->attributes->set('ingreso_huella', $p->nombre); // la auditoría del ingreso lo aclara
        Auth::login($p->user, true);
        $request->session()->regenerate();

        $destino = $p->user->debe_cambiar_clave ? route('mi-clave') : redirect()->intended($p->user->paginaInicial())->getTargetUrl();

        return response()->json(['ok' => true, 'ir' => $destino]);
    }
}
