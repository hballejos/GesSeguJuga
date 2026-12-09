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
        ]);

        // Permisos
        Gate::define('configurar', fn ($u) => $u->rol === 'admin');
        Gate::define('eliminar', fn ($u) => $u->rol === 'admin');
        Gate::define('gestionar', fn ($u) => in_array($u->rol, ['admin', 'administrativo'], true));

        Blade::if('admin', fn () => auth()->check() && auth()->user()->rol === 'admin');
    }
}
