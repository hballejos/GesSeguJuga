<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AdjuntoController;
use App\Http\Controllers\AseguradoraController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\CuotaController;
use App\Http\Controllers\FotoJugadorController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\JugadorController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\ProfesionalController;
use App\Http\Controllers\SiniestroController;
use App\Http\Controllers\TarifaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// ---------- Público ----------
Route::get('/login', [AuthController::class, 'form'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/recibo/{token}', [PagoController::class, 'publico'])->name('recibo.publico')->where('token', '[A-Za-z0-9]{32,40}');
Route::get('/marca/logo', [MarcaController::class, 'logo'])->name('marca.logo');

Route::middleware('auth')->group(function () {

    // ---------- Todos los perfiles (incluido "consulta") ----------
    Route::get('/consulta', [ConsultaController::class, 'index'])->name('consulta')->middleware('rol:admin,administrativo,consulta');
    Route::get('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'ver'])->name('jugadores.foto')->middleware('rol:admin,administrativo,consulta');
    Route::get('/mi-clave', [UsuarioController::class, 'miClave'])->name('mi-clave');
    Route::post('/mi-clave', [UsuarioController::class, 'guardarMiClave']);

    // ---------- Admin + Administrativo ----------
    Route::middleware('rol:admin,administrativo')->group(function () {
        Route::get('/', [InicioController::class, 'index'])->name('inicio');

        // Jugadores
        Route::get('/jugadores', [JugadorController::class, 'index'])->name('jugadores.index');
        Route::get('/jugadores/nuevo', [JugadorController::class, 'create'])->name('jugadores.create');
        Route::get('/jugadores/exportar', [JugadorController::class, 'exportar'])->name('jugadores.exportar');
        Route::post('/jugadores', [JugadorController::class, 'store'])->name('jugadores.store');
        Route::get('/jugadores/{jugador}', [JugadorController::class, 'show'])->name('jugadores.show');
        Route::get('/jugadores/{jugador}/editar', [JugadorController::class, 'edit'])->name('jugadores.edit');
        Route::put('/jugadores/{jugador}', [JugadorController::class, 'update'])->name('jugadores.update');
        Route::get('/jugadores-buscar', [JugadorController::class, 'buscar'])->name('jugadores.buscar');
        Route::post('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'guardar'])->name('jugadores.foto.guardar');
        Route::get('/jugadores/{jugador}/ficha', [JugadorController::class, 'ficha'])->name('jugadores.ficha');
        // Tutores
        Route::post('/jugadores/{jugador}/tutores', [JugadorController::class, 'agregarTutor'])->name('jugadores.tutores.store');
        Route::put('/jugadores/{jugador}/tutores/{tutor}', [JugadorController::class, 'actualizarTutor'])->name('jugadores.tutores.update');
        Route::delete('/jugadores/{jugador}/tutores/{tutor}', [JugadorController::class, 'quitarTutor'])->name('jugadores.tutores.destroy');
        // Actividades del jugador
        Route::post('/jugadores/{jugador}/inscripciones', [JugadorController::class, 'agregarInscripcion'])->name('jugadores.inscripciones.store');
        Route::put('/inscripciones/{inscripcion}', [JugadorController::class, 'actualizarInscripcion'])->name('inscripciones.update');
        // Pólizas
        Route::post('/jugadores/{jugador}/polizas', [JugadorController::class, 'agregarPoliza'])->name('jugadores.polizas.store');
        Route::put('/polizas/{poliza}', [JugadorController::class, 'actualizarPoliza'])->name('polizas.update');

        // Cuotas y cobros
        Route::get('/cuotas', [CuotaController::class, 'index'])->name('cuotas.index');
        Route::post('/cuotas/generar', [CuotaController::class, 'generar'])->name('cuotas.generar');
        Route::get('/cuotas/deudores', [CuotaController::class, 'deudores'])->name('cuotas.deudores');
        Route::post('/jugadores/{jugador}/cuotas', [CuotaController::class, 'agregarManual'])->name('cuotas.manual');
        Route::get('/cobrar', [PagoController::class, 'buscar'])->name('pagos.buscar');
        Route::get('/jugadores/{jugador}/cobrar', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/jugadores/{jugador}/cobrar', [PagoController::class, 'store'])->name('pagos.store');
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');

        // Caja
        Route::get('/caja', [CajaController::class, 'index'])->name('caja.index');
        Route::post('/caja', [CajaController::class, 'store'])->name('caja.store');
        Route::get('/caja/cierres', [CajaController::class, 'cierres'])->name('caja.cierres');
        Route::post('/caja/cierres', [CajaController::class, 'cerrar'])->name('caja.cerrar');

        // Siniestros
        Route::get('/siniestros', [SiniestroController::class, 'index'])->name('siniestros.index');
        Route::get('/siniestros/nuevo', [SiniestroController::class, 'create'])->name('siniestros.create');
        Route::post('/siniestros', [SiniestroController::class, 'store'])->name('siniestros.store');
        Route::get('/siniestros/{siniestro}', [SiniestroController::class, 'show'])->name('siniestros.show');
        Route::put('/siniestros/{siniestro}', [SiniestroController::class, 'update'])->name('siniestros.update');
        Route::get('/siniestros/{siniestro}/legajo', [SiniestroController::class, 'legajo'])->name('siniestros.legajo');
        Route::get('/siniestros/{siniestro}/legajo.zip', [SiniestroController::class, 'zip'])->name('siniestros.zip');
        Route::post('/siniestros/{siniestro}/atenciones', [SiniestroController::class, 'agregarAtencion'])->name('siniestros.atenciones.store');
        Route::put('/atenciones/{atencion}', [SiniestroController::class, 'actualizarAtencion'])->name('atenciones.update');
        Route::post('/siniestros/{siniestro}/gastos', [SiniestroController::class, 'agregarGasto'])->name('siniestros.gastos.store');
        Route::post('/adjuntos/{tipo}/{id}', [AdjuntoController::class, 'store'])->name('adjuntos.store')->where('tipo', 'siniestro|atencion|gasto|pago');
        Route::get('/adjuntos/{adjunto}', [AdjuntoController::class, 'ver'])->name('adjuntos.ver');

        // Profesionales (médicos, kinesiólogos...)
        Route::get('/profesionales', [ProfesionalController::class, 'index'])->name('profesionales.index');
        Route::post('/profesionales', [ProfesionalController::class, 'store'])->name('profesionales.store');
        Route::put('/profesionales/{profesional}', [ProfesionalController::class, 'update'])->name('profesionales.update');
        Route::get('/adjuntos/{adjunto}/descargar', [AdjuntoController::class, 'descargar'])->name('adjuntos.descargar');
    });

    // ---------- Solo Admin: configuración y eliminaciones ----------
    Route::middleware('rol:admin')->group(function () {
        Route::delete('/jugadores/{jugador}', [JugadorController::class, 'destroy'])->name('jugadores.destroy');
        Route::delete('/jugadores/{jugador}/foto', [FotoJugadorController::class, 'quitar'])->name('jugadores.foto.quitar');
        Route::delete('/inscripciones/{inscripcion}', [JugadorController::class, 'eliminarInscripcion'])->name('inscripciones.destroy');
        Route::delete('/polizas/{poliza}', [JugadorController::class, 'eliminarPoliza'])->name('polizas.destroy');
        Route::delete('/cuotas/{cuota}', [CuotaController::class, 'destroy'])->name('cuotas.destroy');
        Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
        Route::post('/caja/{movimiento}/anular', [CajaController::class, 'anular'])->name('caja.anular');
        Route::delete('/siniestros/{siniestro}', [SiniestroController::class, 'destroy'])->name('siniestros.destroy');
        Route::delete('/atenciones/{atencion}', [SiniestroController::class, 'eliminarAtencion'])->name('atenciones.destroy');
        Route::delete('/gastos/{gasto}', [SiniestroController::class, 'eliminarGasto'])->name('gastos.destroy');
        Route::delete('/adjuntos/{adjunto}', [AdjuntoController::class, 'destroy'])->name('adjuntos.destroy');
        Route::delete('/profesionales/{profesional}', [ProfesionalController::class, 'destroy'])->name('profesionales.destroy');

        // Configuración
        Route::get('/config/actividades', [ActividadController::class, 'index'])->name('actividades.index');
        Route::post('/config/actividades', [ActividadController::class, 'store'])->name('actividades.store');
        Route::put('/config/actividades/{actividad}', [ActividadController::class, 'update'])->name('actividades.update');
        Route::delete('/config/actividades/{actividad}', [ActividadController::class, 'destroy'])->name('actividades.destroy');
        Route::post('/config/actividades/{actividad}/categorias', [ActividadController::class, 'agregarCategoria'])->name('categorias.store');
        Route::put('/config/categorias/{categoria}', [ActividadController::class, 'actualizarCategoria'])->name('categorias.update');
        Route::delete('/config/categorias/{categoria}', [ActividadController::class, 'eliminarCategoria'])->name('categorias.destroy');

        Route::get('/config/aseguradoras', [AseguradoraController::class, 'index'])->name('aseguradoras.index');
        Route::post('/config/aseguradoras', [AseguradoraController::class, 'store'])->name('aseguradoras.store');
        Route::put('/config/aseguradoras/{aseguradora}', [AseguradoraController::class, 'update'])->name('aseguradoras.update');
        Route::delete('/config/aseguradoras/{aseguradora}', [AseguradoraController::class, 'destroy'])->name('aseguradoras.destroy');

        Route::get('/config/tarifas', [TarifaController::class, 'index'])->name('tarifas.index');
        Route::post('/config/tarifas', [TarifaController::class, 'store'])->name('tarifas.store');
        Route::delete('/config/tarifas/{tarifa}', [TarifaController::class, 'destroy'])->name('tarifas.destroy');

        Route::get('/config/caja', [CajaController::class, 'categorias'])->name('caja.categorias');
        Route::post('/config/caja', [CajaController::class, 'guardarCategoria'])->name('caja.categorias.store');
        Route::put('/config/caja/{categoria}', [CajaController::class, 'actualizarCategoria'])->name('caja.categorias.update');

        Route::get('/config/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/config/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/config/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');

        Route::get('/config/general', [ConfiguracionController::class, 'index'])->name('config.index');
        Route::post('/config/general', [ConfiguracionController::class, 'guardar'])->name('config.guardar');
        Route::delete('/config/general/logo', [ConfiguracionController::class, 'quitarLogo'])->name('config.quitar-logo');

        Route::get('/config/respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
        Route::post('/config/respaldos', [RespaldoController::class, 'guardar'])->name('respaldos.guardar');
        Route::post('/config/respaldos/clave', [RespaldoController::class, 'guardarClave'])->name('respaldos.clave');
        Route::get('/config/respaldos/google', [RespaldoController::class, 'conectar'])->name('respaldos.google');
        Route::get('/config/respaldos/google/callback', [RespaldoController::class, 'callback'])->name('respaldos.google.callback');
        Route::post('/config/respaldos/google/desconectar', [RespaldoController::class, 'desconectar'])->name('respaldos.desconectar');
        Route::post('/config/respaldos/probar', [RespaldoController::class, 'probar'])->name('respaldos.probar');
        Route::post('/config/respaldos/ahora', [RespaldoController::class, 'ahora'])->name('respaldos.ahora');
        Route::get('/config/respaldos/restaurar', [RespaldoController::class, 'restaurarForm'])->name('respaldos.restaurar');
        Route::post('/config/respaldos/restaurar', [RespaldoController::class, 'restaurar'])->name('respaldos.restaurar.hacer');
        Route::post('/config/respaldos/adjuntos-drive', [RespaldoController::class, 'adjuntosDrive'])->name('respaldos.adjuntos');
        Route::get('/config/respaldos/{respaldo}/descargar', [RespaldoController::class, 'descargar'])->name('respaldos.descargar');

        Route::get('/config/importar', [ImportarController::class, 'index'])->name('importar.index');
        Route::get('/config/importar/plantilla.csv', [ImportarController::class, 'plantilla'])->name('importar.plantilla');
        Route::post('/config/importar', [ImportarController::class, 'importar'])->name('importar.store');
    });
});
