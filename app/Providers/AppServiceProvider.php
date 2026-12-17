<?php

namespace App\Providers;

use App\Models\Adjunto;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        $zona = env('APP_TIMEZONE', 'America/Argentina/Buenos_Aires');
        config(['app.timezone' => $zona]);
        date_default_timezone_set($zona);
        Carbon::setLocale('es');

        // Laravel 13 renombró las vistas de paginación de Bootstrap 3
        $b3 = View::exists('pagination::bootstrap-3');
        Paginator::defaultView($b3 ? 'pagination::bootstrap-3' : 'pagination::default');
        Paginator::defaultSimpleView($b3 ? 'pagination::simple-bootstrap-3' : 'pagination::simple-default');

        // Nombres cortos en la base para los adjuntos (por si se renombran las clases)
        Relation::enforceMorphMap([
            'siniestro' => \App\Models\Siniestro::class,
            'atencion' => \App\Models\Atencion::class,
            'gasto' => \App\Models\GastoSiniestro::class,
            'pago' => \App\Models\Pago::class,
            'poliza' => \App\Models\Poliza::class,
            'jugador' => \App\Models\Jugador::class,
        ]);

        // Correo saliente configurado desde el sistema (si la base todavía no existe, se ignora)
        try {
            \App\Support\Correo::aplicar();
        } catch (\Throwable) {
        }

        // Permisos por perfil: @can('jugadores.editar') en las vistas, ->middleware('permiso:...') en las rutas
        Gate::before(fn ($u, string $permiso) => \App\Support\Permisos::existe($permiso) ? $u->puede($permiso) : null);

        // Auditoría de ingresos al sistema
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            $huella = app()->runningInConsole() ? null : request()->attributes->get('ingreso_huella');
            \App\Support\Auditor::registrar('ingreso', 'Sistema', $huella ? 'Ingresó con huella desde "'.$huella.'"' : 'Ingresó al sistema');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($e) {
            \App\Support\Auditor::registrar('salida', 'Sistema', 'Salió del sistema');
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function ($e) {
            $email = mb_substr((string) ($e->credentials['email'] ?? ''), 0, 120);
            \App\Support\Auditor::registrar('ingreso_fallido', 'Sistema', 'Intento de ingreso fallido con el email "'.$email.'"'.($e->user ? '' : ' (no existe ese usuario)'));
        });

        Blade::if('admin', fn () => auth()->check() && auth()->user()->esAdmin());
    }
}
