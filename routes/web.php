<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AdjuntoController;
use App\Http\Controllers\AseguradoraController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\ClaveController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\CuotaController;
use App\Http\Controllers\FotoJugadorController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\InformeController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\JugadorController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PolizaController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProfesionalController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\SeguroController;
use App\Http\Controllers\SiniestroController;
use App\Http\Controllers\TarifaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
 | Cada ruta pide un permiso del perfil (ver App\Support\Permisos y Configuración → Usuarios → Perfiles).
 | 'permiso:a|b' = alcanza con tener uno de los dos.
 */

// ---------- Público ----------
Route::get('/login', [AuthController::class, 'form'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::post('/login/huella/opciones', [PasskeyController::class, 'opcionesIngreso'])->name('huella.opciones')->middleware(['guest', 'throttle:20,1']);
Route::post('/login/huella', [PasskeyController::class, 'ingresar'])->name('huella.ingresar')->middleware(['guest', 'throttle:10,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/recibo/{token}', [PagoController::class, 'publico'])->name('recibo.publico')->where('token', '[A-Za-z0-9]{32,40}');
Route::get('/marca/logo', [MarcaController::class, 'logo'])->name('marca.logo');

// Recuperar la contraseña por email
Route::middleware('guest')->group(function () {
    Route::get('/olvide-mi-clave', [ClaveController::class, 'pedir'])->name('clave.pedir');
    Route::post('/olvide-mi-clave', [ClaveController::class, 'enviar'])->name('clave.enviar')->middleware('throttle:5,10');
    Route::get('/restablecer-clave/{token}', [ClaveController::class, 'formulario'])->name('password.reset');
    Route::post('/restablecer-clave', [ClaveController::class, 'restablecer'])->name('clave.restablecer')->middleware('throttle:10,10');
});

Route::middleware('auth')->group(function () {

    // ---------- Cualquier usuario activo ----------
    Route::get('/mi-clave', [UsuarioController::class, 'miClave'])->name('mi-clave');
    Route::post('/mi-clave', [UsuarioController::class, 'guardarMiClave']);
    Route::post('/mi-clave/huella/opciones', [PasskeyController::class, 'opcionesRegistro'])->name('huella.registro.opciones');
    Route::post('/mi-clave/huella', [PasskeyController::class, 'registrar'])->name('huella.registrar')->middleware('throttle:10,1');
    Route::delete('/mi-clave/huella/{passkey}', [PasskeyController::class, 'quitar'])->name('huella.quitar');

    Route::get('/', [InicioController::class, 'index'])->name('inicio')->middleware('permiso:inicio.ver');
    Route::get('/consulta', [ConsultaController::class, 'index'])->name('consulta')->middleware('permiso:consulta.dni');
    Route::get('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'ver'])->name('jugadores.foto')->middleware('permiso:jugadores.ver|consulta.dni');

    // ---------- Jugadores ----------
    Route::middleware('permiso:jugadores.ver')->group(function () {
        Route::get('/jugadores', [JugadorController::class, 'index'])->name('jugadores.index');
        Route::get('/jugadores-buscar', [JugadorController::class, 'buscar'])->name('jugadores.buscar');
        Route::get('/jugadores-historicos', [JugadorController::class, 'historicos'])->name('jugadores.historicos');
        Route::get('/jugadores/ficha-alta', [JugadorController::class, 'fichaAlta'])->name('jugadores.ficha-alta');
        Route::get('/jugadores/exportar', [JugadorController::class, 'exportar'])->name('jugadores.exportar')->middleware('permiso:jugadores.exportar');
        Route::get('/jugadores/nuevo', [JugadorController::class, 'create'])->name('jugadores.create')->middleware('permiso:jugadores.editar');
        Route::get('/jugadores/{jugador}', [JugadorController::class, 'show'])->name('jugadores.show');
        Route::get('/jugadores/{jugador}/ficha', [JugadorController::class, 'ficha'])->name('jugadores.ficha');
    });
    Route::middleware('permiso:jugadores.editar')->group(function () {
        Route::post('/jugadores', [JugadorController::class, 'store'])->name('jugadores.store');
        Route::get('/jugadores/{jugador}/editar', [JugadorController::class, 'edit'])->name('jugadores.edit');
        Route::put('/jugadores/{jugador}', [JugadorController::class, 'update'])->name('jugadores.update');
        Route::post('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'guardar'])->name('jugadores.foto.guardar');
        Route::post('/jugadores/{jugador}/tutores', [JugadorController::class, 'agregarTutor'])->name('jugadores.tutores.store');
        Route::put('/jugadores/{jugador}/tutores/{tutor}', [JugadorController::class, 'actualizarTutor'])->name('jugadores.tutores.update');
        Route::delete('/jugadores/{jugador}/tutores/{tutor}', [JugadorController::class, 'quitarTutor'])->name('jugadores.tutores.destroy');
        Route::post('/jugadores/{jugador}/inscripciones', [JugadorController::class, 'agregarInscripcion'])->name('jugadores.inscripciones.store');
        Route::put('/inscripciones/{inscripcion}', [JugadorController::class, 'actualizarInscripcion'])->name('inscripciones.update');
        Route::post('/jugadores-periodo/alta', [JugadorController::class, 'darAltaPeriodo'])->name('jugadores.periodo.alta');
        Route::post('/jugadores-periodo/historicos', [JugadorController::class, 'pasarHistoricos'])->name('jugadores.periodo.historicos');
    });
    Route::post('/jugadores-periodo/todos', [JugadorController::class, 'todosHistoricos'])->name('jugadores.periodo.todos')->middleware('permiso:jugadores.inicio_periodo');

    // ---------- Auditoría ----------
    Route::middleware('permiso:config.auditoria')->group(function () {
        Route::get('/config/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('/config/auditoria/exportar', [AuditoriaController::class, 'exportar'])->name('auditoria.exportar');
        Route::get('/config/auditoria/{auditoria}', [AuditoriaController::class, 'show'])->name('auditoria.show')->whereNumber('auditoria');
    });
    Route::middleware('permiso:jugadores.eliminar')->group(function () {
        Route::delete('/jugadores/{jugador}', [JugadorController::class, 'destroy'])->name('jugadores.destroy');
        Route::delete('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'quitar'])->name('jugadores.foto.quitar');
        Route::delete('/inscripciones/{inscripcion}', [JugadorController::class, 'eliminarInscripcion'])->name('inscripciones.destroy');
    });

    // ---------- Seguros ----------
    Route::middleware('permiso:seguros.ver')->group(function () {
        Route::get('/seguros', [SeguroController::class, 'index'])->name('seguros.index');
        Route::get('/seguros/listado', [SeguroController::class, 'listado'])->name('seguros.listado');
    });
    Route::middleware('permiso:seguros.gestionar')->group(function () {
        Route::post('/seguros/altas', [SeguroController::class, 'altas'])->name('seguros.altas');
        Route::post('/seguros/bajas', [SeguroController::class, 'bajas'])->name('seguros.bajas');
        Route::post('/jugadores/{jugador}/coberturas', [SeguroController::class, 'altaJugador'])->name('coberturas.store');
        Route::post('/coberturas/{cobertura}/baja', [SeguroController::class, 'bajaCobertura'])->name('coberturas.baja');
        Route::put('/coberturas/{cobertura}', [SeguroController::class, 'actualizarCobertura'])->name('coberturas.update');
    });
    Route::delete('/coberturas/{cobertura}', [SeguroController::class, 'eliminarCobertura'])->name('coberturas.destroy')->middleware('permiso:seguros.eliminar');

    // ---------- Cuotas y cobros ----------
    Route::middleware('permiso:cuotas.ver')->group(function () {
        Route::get('/cuotas', [CuotaController::class, 'index'])->name('cuotas.index');
        Route::get('/cuotas/deudores', [CuotaController::class, 'deudores'])->name('cuotas.deudores');
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');
    });
    Route::middleware('permiso:cuotas.cobrar')->group(function () {
        Route::post('/cuotas/generar', [CuotaController::class, 'generar'])->name('cuotas.generar');
        Route::post('/jugadores/{jugador}/cuotas', [CuotaController::class, 'agregarManual'])->name('cuotas.manual');
        Route::get('/cobrar', [PagoController::class, 'buscar'])->name('pagos.buscar');
        Route::get('/jugadores/{jugador}/cobrar', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/jugadores/{jugador}/cobrar', [PagoController::class, 'store'])->name('pagos.store');
    });
    Route::middleware('permiso:cuotas.anular')->group(function () {
        Route::delete('/cuotas/{cuota}', [CuotaController::class, 'destroy'])->name('cuotas.destroy');
        Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
    });

    // ---------- Caja ----------
    Route::get('/caja', [CajaController::class, 'index'])->name('caja.index')->middleware('permiso:caja.ver');
    Route::get('/caja/cierres', [CajaController::class, 'cierres'])->name('caja.cierres')->middleware('permiso:caja.ver');
    Route::post('/caja', [CajaController::class, 'store'])->name('caja.store')->middleware('permiso:caja.cargar');
    Route::post('/caja/cierres', [CajaController::class, 'cerrar'])->name('caja.cerrar')->middleware('permiso:caja.cerrar');
    Route::post('/caja/{movimiento}/anular', [CajaController::class, 'anular'])->name('caja.anular')->middleware('permiso:caja.anular');

    // ---------- Siniestros y profesionales ----------
    Route::middleware('permiso:siniestros.ver')->group(function () {
        Route::get('/siniestros', [SiniestroController::class, 'index'])->name('siniestros.index');
        Route::get('/siniestros/nuevo', [SiniestroController::class, 'create'])->name('siniestros.create')->middleware('permiso:siniestros.editar');
        Route::get('/siniestros/{siniestro}', [SiniestroController::class, 'show'])->name('siniestros.show');
        Route::get('/siniestros/{siniestro}/legajo', [SiniestroController::class, 'legajo'])->name('siniestros.legajo');
        Route::get('/siniestros/{siniestro}/legajo.zip', [SiniestroController::class, 'zip'])->name('siniestros.zip');
        Route::get('/siniestros/{siniestro}/presentacion', [PresentacionController::class, 'index'])->name('siniestros.presentacion');
        Route::get('/siniestros/{siniestro}/presentacion/{documento}', [PresentacionController::class, 'descargar'])->name('siniestros.presentacion.descargar')
            ->where('documento', 'denuncia|nota-pdf|nota-word|liquidacion|zip');
    });
    Route::middleware('permiso:siniestros.editar')->group(function () {
        Route::post('/siniestros', [SiniestroController::class, 'store'])->name('siniestros.store');
        Route::put('/siniestros/{siniestro}', [SiniestroController::class, 'update'])->name('siniestros.update');
        Route::post('/siniestros/{siniestro}/atenciones', [SiniestroController::class, 'agregarAtencion'])->name('siniestros.atenciones.store');
        Route::put('/atenciones/{atencion}', [SiniestroController::class, 'actualizarAtencion'])->name('atenciones.update');
        Route::post('/siniestros/{siniestro}/gastos', [SiniestroController::class, 'agregarGasto'])->name('siniestros.gastos.store');
        Route::post('/gastos/{gasto}/reintegrable', [SiniestroController::class, 'reintegrable'])->name('gastos.reintegrable');
        Route::post('/siniestros/{siniestro}/presentado', [PresentacionController::class, 'marcarPresentado'])->name('siniestros.presentado');
    });
    Route::middleware('permiso:siniestros.eliminar')->group(function () {
        Route::delete('/siniestros/{siniestro}', [SiniestroController::class, 'destroy'])->name('siniestros.destroy');
        Route::delete('/atenciones/{atencion}', [SiniestroController::class, 'eliminarAtencion'])->name('atenciones.destroy');
        Route::delete('/gastos/{gasto}', [SiniestroController::class, 'eliminarGasto'])->name('gastos.destroy');
    });
    Route::get('/profesionales', [ProfesionalController::class, 'index'])->name('profesionales.index')->middleware('permiso:siniestros.ver|profesionales.gestionar');
    Route::middleware('permiso:profesionales.gestionar')->group(function () {
        Route::post('/profesionales', [ProfesionalController::class, 'store'])->name('profesionales.store');
        Route::put('/profesionales/{profesional}', [ProfesionalController::class, 'update'])->name('profesionales.update');
        Route::delete('/profesionales/{profesional}', [ProfesionalController::class, 'destroy'])->name('profesionales.destroy');
    });

    // ---------- Archivos adjuntos (el permiso fino se revisa según a qué pertenece el archivo) ----------
    Route::post('/adjuntos/{tipo}/{id}', [AdjuntoController::class, 'store'])->name('adjuntos.store')->where('tipo', 'siniestro|atencion|gasto|pago|poliza|jugador');
    Route::get('/adjuntos/{adjunto}', [AdjuntoController::class, 'ver'])->name('adjuntos.ver');
    Route::get('/adjuntos/{adjunto}/descargar', [AdjuntoController::class, 'descargar'])->name('adjuntos.descargar');
    Route::delete('/adjuntos/{adjunto}', [AdjuntoController::class, 'destroy'])->name('adjuntos.destroy');

    // ---------- Informes ----------
    Route::middleware('permiso:informes.ver')->group(function () {
        Route::get('/informes', [InformeController::class, 'index'])->name('informes.index');
        Route::get('/informes/{informe}', [InformeController::class, 'ver'])->name('informes.ver')->where('informe', '[a-z]+');
    });

    // ---------- Configuración ----------
    Route::middleware('permiso:config.actividades')->group(function () {
        Route::get('/config/actividades', [ActividadController::class, 'index'])->name('actividades.index');
        Route::post('/config/actividades', [ActividadController::class, 'store'])->name('actividades.store');
        Route::put('/config/actividades/{actividad}', [ActividadController::class, 'update'])->name('actividades.update');
        Route::delete('/config/actividades/{actividad}', [ActividadController::class, 'destroy'])->name('actividades.destroy');
        Route::post('/config/actividades/{actividad}/categorias', [ActividadController::class, 'agregarCategoria'])->name('categorias.store');
        Route::put('/config/categorias/{categoria}', [ActividadController::class, 'actualizarCategoria'])->name('categorias.update');
        Route::delete('/config/categorias/{categoria}', [ActividadController::class, 'eliminarCategoria'])->name('categorias.destroy');
    });

    Route::middleware('permiso:config.aseguradoras')->group(function () {
        Route::get('/config/aseguradoras', [AseguradoraController::class, 'index'])->name('aseguradoras.index');
        Route::post('/config/aseguradoras', [AseguradoraController::class, 'store'])->name('aseguradoras.store');
        Route::put('/config/aseguradoras/{aseguradora}', [AseguradoraController::class, 'update'])->name('aseguradoras.update');
        Route::delete('/config/aseguradoras/{aseguradora}', [AseguradoraController::class, 'destroy'])->name('aseguradoras.destroy');
        Route::post('/config/aseguradoras/{aseguradora}/polizas', [PolizaController::class, 'store'])->name('polizas.store');
        Route::put('/config/polizas/{poliza}', [PolizaController::class, 'update'])->name('polizas.update');
        Route::delete('/config/polizas/{poliza}', [PolizaController::class, 'destroy'])->name('polizas.destroy');
    });

    Route::middleware('permiso:config.tarifas')->group(function () {
        Route::get('/config/tarifas', [TarifaController::class, 'index'])->name('tarifas.index');
        Route::post('/config/tarifas', [TarifaController::class, 'store'])->name('tarifas.store');
        Route::post('/config/tarifas/varias', [TarifaController::class, 'varias'])->name('tarifas.varias');
        Route::post('/config/tarifas/aumento', [TarifaController::class, 'aumento'])->name('tarifas.aumento');
        Route::delete('/config/tarifas/{tarifa}', [TarifaController::class, 'destroy'])->name('tarifas.destroy');
    });

    Route::middleware('permiso:config.caja')->group(function () {
        Route::get('/config/caja', [CajaController::class, 'categorias'])->name('caja.categorias');
        Route::post('/config/caja', [CajaController::class, 'guardarCategoria'])->name('caja.categorias.store');
        Route::put('/config/caja/{categoria}', [CajaController::class, 'actualizarCategoria'])->name('caja.categorias.update');
    });

    Route::middleware('permiso:config.usuarios')->group(function () {
        Route::get('/config/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/config/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/config/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::post('/config/usuarios/{usuario}/blanquear', [UsuarioController::class, 'blanquear'])->name('usuarios.blanquear');
        Route::delete('/config/usuarios/{usuario}/huellas', [PasskeyController::class, 'quitarDeUsuario'])->name('usuarios.huellas.quitar');
        Route::post('/config/perfiles', [PerfilController::class, 'store'])->name('perfiles.store');
        Route::put('/config/perfiles/{perfil}', [PerfilController::class, 'update'])->name('perfiles.update');
        Route::delete('/config/perfiles/{perfil}', [PerfilController::class, 'destroy'])->name('perfiles.destroy');
    });

    Route::middleware('permiso:config.club')->group(function () {
        Route::get('/config/general', [ConfiguracionController::class, 'index'])->name('config.index');
        Route::post('/config/general', [ConfiguracionController::class, 'guardar'])->name('config.guardar');
        Route::delete('/config/general/logo', [ConfiguracionController::class, 'quitarLogo'])->name('config.quitar-logo');
        Route::post('/config/correo/probar', [ConfiguracionController::class, 'probarCorreo'])->name('config.correo.probar');
        Route::get('/config/general/certificado-cbu/{n}', [ConfiguracionController::class, 'verComprobanteCbu'])->name('config.cbu')->whereNumber('n');
        Route::delete('/config/general/certificado-cbu/{n}', [ConfiguracionController::class, 'quitarComprobanteCbu'])->name('config.cbu.quitar')->whereNumber('n');
    });

    Route::middleware('permiso:config.respaldos')->group(function () {
        Route::get('/config/respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
        Route::post('/config/respaldos', [RespaldoController::class, 'guardar'])->name('respaldos.guardar');
        Route::post('/config/respaldos/clave', [RespaldoController::class, 'guardarClave'])->name('respaldos.clave');
        Route::get('/config/respaldos/google', [RespaldoController::class, 'conectar'])->name('respaldos.google');
        Route::post('/config/respaldos/google/verificar', [RespaldoController::class, 'verificar'])->name('respaldos.google.verificar');
        Route::post('/config/respaldos/google/propia', [RespaldoController::class, 'aplicacionPropia'])->name('respaldos.google.propia');
        Route::post('/config/respaldos/google/desconectar', [RespaldoController::class, 'desconectar'])->name('respaldos.desconectar');
        Route::post('/config/respaldos/probar', [RespaldoController::class, 'probar'])->name('respaldos.probar');
        Route::post('/config/respaldos/ahora', [RespaldoController::class, 'ahora'])->name('respaldos.ahora');
        Route::get('/config/respaldos/restaurar', [RespaldoController::class, 'restaurarForm'])->name('respaldos.restaurar');
        Route::post('/config/respaldos/restaurar', [RespaldoController::class, 'restaurar'])->name('respaldos.restaurar.hacer');
        Route::post('/config/respaldos/adjuntos-drive', [RespaldoController::class, 'adjuntosDrive'])->name('respaldos.adjuntos');
        Route::get('/config/respaldos/{respaldo}/descargar', [RespaldoController::class, 'descargar'])->name('respaldos.descargar');
    });

    Route::middleware('permiso:config.importar')->group(function () {
        Route::get('/config/importar', [ImportarController::class, 'index'])->name('importar.index');
        Route::get('/config/importar/plantilla.xlsx', [ImportarController::class, 'plantilla'])->name('importar.plantilla');
        Route::post('/config/importar', [ImportarController::class, 'importar'])->name('importar.store');
    });
});
