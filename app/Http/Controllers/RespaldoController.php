<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Respaldo;
use App\Services\RespaldoService;
use App\Support\Respaldo\ClienteDrive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Configuración → Copias de seguridad (solo administrador). */
class RespaldoController extends Controller
{
    public function __construct(private RespaldoService $servicio)
    {
    }

    public function index()
    {
        return view('config.respaldos', [
            'googleConfigurado' => $this->servicio->googleConfigurado(),
            'conectado' => $this->servicio->driveConectado(),
            'email' => cfg('google_email'),
            'tieneClave' => (bool) $this->servicio->clave(),
            'claveFecha' => cfg('respaldo_clave_fecha'),
            'claveIlegible' => cfg('respaldo_clave') && ! $this->servicio->clave(),
            'valores' => [
                'drive_activo' => cfg('respaldo_drive_activo', '0'),
                'hora' => cfg('respaldo_hora', '3'),
                'local_activo' => cfg('respaldo_local_activo', '0'),
                'local_dia' => cfg('respaldo_local_dia', '0'),
                'local_cantidad' => cfg('respaldo_local_cantidad', '4'),
            ],
            'historial' => Respaldo::with('usuario')->latest('id')->limit(40)->get(),
            'estado' => $this->servicio->estado(),
            'cron' => $this->comandoCron(),
            'appPropia' => $this->servicio->credenciales()['propia'],
            'appPropiaId' => cfg('google_propio_id'),
        ]);
    }

    public function guardar(Request $request)
    {
        $d = $request->validate([
            'hora' => ['required', 'integer', 'min:0', 'max:23'],
            'local_dia' => ['required', 'integer', 'min:0', 'max:6'],
            'local_cantidad' => ['required', 'integer', 'min:1', 'max:12'],
        ]);
        $driveActivo = $request->boolean('drive_activo');
        if ($driveActivo && (! $this->servicio->driveConectado() || ! $this->servicio->clave())) {
            return back()->with('error', 'Para activar las copias en Drive primero conectá Google Drive y cargá la clave de cifrado.');
        }
        Configuracion::guardar('respaldo_drive_activo', $driveActivo ? '1' : '0');
        Configuracion::guardar('respaldo_local_activo', $request->boolean('local_activo') ? '1' : '0');
        Configuracion::guardar('respaldo_hora', (string) $d['hora']);
        Configuracion::guardar('respaldo_local_dia', (string) $d['local_dia']);
        Configuracion::guardar('respaldo_local_cantidad', (string) $d['local_cantidad']);

        return back()->with('ok', 'Programación guardada.');
    }

    public function guardarClave(Request $request)
    {
        $request->validate([
            'clave' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
            'guardada' => ['accepted'],
        ], [
            'clave.min' => 'La clave tiene que tener al menos 12 caracteres.',
            'clave.confirmed' => 'Las dos claves no coinciden.',
            'guardada.accepted' => 'Confirmá que guardaste la clave en un lugar seguro.',
        ]);
        $habia = (bool) $this->servicio->clave();
        $this->servicio->guardarClave($request->input('clave'));

        return back()->with('ok', $habia
            ? 'Clave cambiada. Las copias nuevas usan esta clave; las anteriores se siguen abriendo solo con la clave vieja.'
            : 'Clave guardada.');
    }

    /** Conexión con código: el sistema muestra un código y la persona lo escribe en google.com/device. */
    public function conectar(Request $request)
    {
        if (! $this->servicio->googleConfigurado()) {
            return redirect()->route('respaldos.index')->with('error', 'La conexión con Google no está habilitada en esta instalación.');
        }
        try {
            $c = ClienteDrive::pedirCodigo($this->servicio->credenciales()['id']);
        } catch (Throwable $e) {
            return redirect()->route('respaldos.index')->with('error', $e->getMessage());
        }
        $request->session()->put('google_dispositivo', [
            'device_code' => $c['device_code'],
            'vence' => now()->addSeconds($c['expires_in'])->timestamp,
            'intervalo' => $c['interval'],
        ]);

        return view('config.respaldos_google', [
            'codigo' => $c['user_code'],
            'url' => $c['verification_url'],
            'intervalo' => $c['interval'],
            'minutos' => intdiv($c['expires_in'], 60),
        ]);
    }

    /** La pantalla del código pregunta cada unos segundos si ya se aceptó en Google (JSON). */
    public function verificar(Request $request)
    {
        $d = $request->session()->get('google_dispositivo');
        if (! $d || now()->timestamp > $d['vence']) {
            return response()->json(['estado' => 'vencido', 'mensaje' => 'El código venció. Pedí uno nuevo.']);
        }
        $c = $this->servicio->credenciales();
        try {
            $r = ClienteDrive::consultarCodigo($c['id'], $c['secreto'], $d['device_code']);
        } catch (Throwable $e) {
            return response()->json(['estado' => 'error', 'mensaje' => $e->getMessage()]);
        }
        if ($r['estado'] !== 'ok') {
            return response()->json(['estado' => $r['estado'], 'mensaje' => match ($r['estado']) {
                'denegado' => 'No se dio el permiso en Google. Podés intentar de nuevo.',
                'sin_drive' => 'Google conectó sin el permiso de Drive: en la pantalla de permisos hay que tildar "Ver, editar, crear y borrar solo los archivos de Google Drive que uses con esta app". Quitá el acceso en myaccount.google.com/connections y pedí un código nuevo.',
                'vencido' => 'El código venció. Pedí uno nuevo.',
                default => 'Esperando que aceptes en Google…',
            }]);
        }

        $request->session()->forget('google_dispositivo');
        $cuentaAnterior = cfg('google_email');
        Configuracion::guardar('google_token', Crypt::encryptString($r['refresh_token']));
        Configuracion::guardar('google_email', $r['email'] ?? '');
        if ($cuentaAnterior !== ($r['email'] ?? '')) {
            foreach (['google_carpeta_raiz', 'google_carpeta_base', 'google_carpeta_adjuntos'] as $k) {
                Configuracion::guardar($k, '');
            }
        }
        $request->session()->flash('ok', 'Google Drive conectado'.($r['email'] ? ' con '.$r['email'] : '').'. Ahora cargá la clave de cifrado y activá las copias.');

        return response()->json(['estado' => 'ok', 'redirect' => route('respaldos.index')]);
    }

    /** Opción avanzada: el club usa su propia aplicación de Google en lugar de la de HB. */
    public function aplicacionPropia(Request $request)
    {
        if ($request->boolean('quitar')) {
            Configuracion::guardar('google_propio_id', '');
            Configuracion::guardar('google_propio_secreto', '');
        } else {
            $d = $request->validate([
                'google_propio_id' => ['required', 'string', 'max:200', 'regex:/\.apps\.googleusercontent\.com$/'],
                'google_propio_secreto' => ['required', 'string', 'max:200'],
            ], ['google_propio_id.regex' => 'El ID de cliente termina en ".apps.googleusercontent.com".']);
            Configuracion::guardar('google_propio_id', trim($d['google_propio_id']));
            Configuracion::guardar('google_propio_secreto', Crypt::encryptString(trim($d['google_propio_secreto'])));
        }
        // Con otra aplicación, la conexión anterior ya no sirve
        Configuracion::guardar('google_token', '');
        Configuracion::guardar('respaldo_drive_activo', '0');

        return back()->with('ok', $request->boolean('quitar')
            ? 'Se volvió a la aplicación de Google de HB Tecnología. Conectá Google Drive de nuevo.'
            : 'Aplicación de Google propia guardada. Conectá Google Drive de nuevo.');
    }

    public function desconectar()
    {
        // Se guardan la cuenta y las carpetas: si se vuelve a conectar la misma cuenta, sigue usando las mismas
        Configuracion::guardar('google_token', '');
        Configuracion::guardar('respaldo_drive_activo', '0');

        return back()->with('ok', 'Google Drive desconectado. Las copias que ya están en Drive no se borraron.');
    }

    public function probar()
    {
        try {
            $d = $this->servicio->cliente();
            $c = $this->servicio->carpetas($d);
            $n = count($d->listar($c['base']));

            return back()->with('ok', "Conexión correcta. Hay {$n} copia(s) de la base en Drive.");
        } catch (Throwable $e) {
            return back()->with('error', 'Falló la prueba: '.$e->getMessage());
        }
    }

    public function ahora(Request $request)
    {
        $request->validate(['destino' => ['required', Rule::in(['drive', 'local'])]]);
        try {
            $r = $request->input('destino') === 'drive'
                ? $this->servicio->copiaDrive('manual', $request->user()->id)
                : $this->servicio->copiaLocal('manual', $request->user()->id);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        \App\Support\Auditor::registrar('respaldo', 'Copias de seguridad', 'Hizo una copia de seguridad manual ('.$r->destinoNombre().'): '.($r->estado === 'ok' ? 'correcta' : 'con error'));

        return $r->estado === 'ok'
            ? back()->with('ok', 'Copia hecha. '.$r->mensaje)
            : back()->with('error', 'La copia falló: '.$r->mensaje);
    }

    public function descargar(Respaldo $respaldo)
    {
        \App\Support\Auditor::registrar('descarga', 'Copias de seguridad', 'Descargó la copia de seguridad del '.$respaldo->created_at->format('d/m/Y H:i').' ('.$respaldo->destinoNombre().')');
        try {
            if ($respaldo->destino === 'local') {
                $ruta = $this->servicio->rutaLocal($respaldo);
                abort_unless($ruta, 404, 'La copia ya no está en el servidor.');

                return response()->download($ruta);
            }
            abort_unless($respaldo->drive_id, 404, 'La copia ya no está en Drive.');
            $ruta = $this->servicio->descargarDescifrada($respaldo);

            return response()->download($ruta)->deleteFileAfterSend(true);
        } catch (Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }

            return back()->with('error', $e->getMessage());
        }
    }

    // ---------- Restaurar ----------
    public function restaurarForm(Request $request)
    {
        $respaldo = $request->filled('respaldo') ? Respaldo::findOrFail($request->integer('respaldo')) : null;
        abort_if($respaldo && ! $this->restaurable($respaldo), 404, 'Esa copia no se puede restaurar.');

        return view('config.respaldos_restaurar', [
            'respaldo' => $respaldo,
            'claveDistinta' => $respaldo && $respaldo->destino === 'drive' && $respaldo->clave_huella && $this->servicio->clave()
                && $respaldo->clave_huella !== RespaldoService::huella($this->servicio->clave()),
            'tieneClave' => (bool) $this->servicio->clave(),
            'driveOk' => $this->servicio->driveConectado(),
            'maxSubida' => ini_get('upload_max_filesize'),
        ]);
    }

    public function restaurar(Request $request)
    {
        $request->validate([
            'respaldo' => ['nullable', 'integer'],
            'archivo' => ['required_without:respaldo', 'nullable', 'file'],
            'clave_copia' => ['nullable', 'string', 'max:200'],
            'confirmar' => ['required', Rule::in(['RESTAURAR'])],
            'password' => ['required', 'string'],
        ], [
            'confirmar.in' => 'Escribí RESTAURAR en mayúsculas para confirmar.',
            'archivo.required_without' => 'Elegí el archivo de la copia.',
        ]);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.'])->withInput($request->except('password', 'clave_copia'));
        }

        $respaldo = $request->filled('respaldo') ? Respaldo::findOrFail($request->integer('respaldo')) : null;
        abort_if($respaldo && ! $this->restaurable($respaldo), 404);
        $clave = $request->input('clave_copia') ?: null;

        try {
            // 1) Preparar y verificar la copia (si algo está mal, no se toca nada)
            if ($respaldo) {
                [$gz, $dirAdj] = $this->servicio->prepararRestauracion($respaldo, null, $clave);
                $descripcion = 'la copia del '.$respaldo->created_at->format('d/m/Y H:i').' ('.$respaldo->destinoNombre().')';
            } else {
                $archivo = $request->file('archivo');
                [$gz, $dirAdj] = $this->servicio->prepararRestauracion($archivo->getRealPath(), $archivo->getClientOriginalName(), $clave);
                $descripcion = 'el archivo '.Str::limit($archivo->getClientOriginalName(), 80);
            }

            // 2) Copia de seguridad de cómo está todo ahora
            $previa = $this->servicio->copiaLocal('restauracion', $request->user()->id);
            if ($previa->estado !== 'ok') {
                return back()->with('error', 'No se restauró nada: falló la copia previa de seguridad ('.$previa->mensaje.').');
            }

            // 3) Restaurar
            $r = $this->servicio->restaurar($gz, $dirAdj, $respaldo?->destino === 'drive' && $request->boolean('adjuntos'), $clave, $request->user()->id, $descripcion, $this->servicio->rutaLocal($previa));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo restaurar: '.$e->getMessage());
        }

        \App\Support\Auditor::registrar('restauracion', 'Copias de seguridad', 'Restauró '.$descripcion.'. Antes se guardó la copia '.$previa->archivo);

        // La tabla de sesiones se vació: la sesión actual se vuelve a guardar como nueva
        $manejador = $request->session()->getHandler();
        if (method_exists($manejador, 'setExists')) {
            $manejador->setExists(false);
        }

        return redirect()->route('respaldos.index')->with('ok', $r->mensaje.' Antes se guardó una copia de cómo estaba todo ('.$previa->archivo.').');
    }

    public function adjuntosDrive()
    {
        try {
            $clave = $this->servicio->clave() ?? throw new \RuntimeException('Falta cargar la clave de cifrado.');
            [$b, $ig, $err] = $this->servicio->restaurarAdjuntosDrive($clave);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $msg = "Adjuntos desde Drive: {$b} recuperados, {$ig} ya estaban bien.";

        return $err ? back()->with('error', $msg." {$err} con error (ver el registro del sistema).") : back()->with('ok', $msg);
    }

    private function restaurable(Respaldo $r): bool
    {
        return $r->estado === 'ok' && (($r->destino === 'drive' && $r->drive_id) || ($r->destino === 'local' && $r->archivo));
    }

    /** Comando para la tarea programada (cron) del hosting. */
    private function comandoCron(): string
    {
        $php = PHP_BINARY;
        if (preg_match('/(lsphp|php-cgi|php-fpm|httpd|apache)/i', basename($php))) {
            $candidato = dirname($php).'/php';
            $php = is_file($candidato) ? $candidato : 'php';
        }

        return 'cd '.base_path().' && '.$php.' artisan club:respaldo --programado';
    }
}
