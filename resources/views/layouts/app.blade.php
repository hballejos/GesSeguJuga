<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>@yield('titulo', 'Inicio') · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body>
<div class="app">
    <aside class="lateral">
        <div class="marca">
            <a href="{{ auth()->user()->paginaInicial() }}" class="marca-club">
                @if ($logoClub = \App\Support\Marca::logoClub())
                    <img src="{{ $logoClub }}" alt="" class="marca-logo">
                @endif
                <span>{{ \App\Support\Marca::nombreClub() }}<small>{{ \App\Support\Marca::subtitulo() }}</small></span>
            </a>
            <button type="button" class="menu-movil" aria-label="Menú">☰</button>
        </div>
        @php($r = request()->route()?->getName() ?? '')
        <nav>
            @can('inicio.ver')<a href="{{ route('inicio') }}" class="{{ $r === 'inicio' ? 'activo' : '' }}">Inicio</a>@endcan
            @can('consulta.dni')<a href="{{ route('consulta') }}" class="{{ $r === 'consulta' ? 'activo' : '' }}">Consulta por DNI</a>@endcan

            @include('partials.menu-grupo', ['id' => 'jugadores', 'titulo' => 'Jugadores', 'items' => [
                ['Jugadores del período', 'jugadores.index', ['jugadores.index', 'jugadores.show', 'jugadores.edit', 'jugadores.ficha'], 'jugadores.ver'],
                ['Nuevo jugador', 'jugadores.create', null, 'jugadores.editar'],
                ['Jugadores históricos', 'jugadores.historicos', null, 'jugadores.ver'],
            ]])

            @include('partials.menu-grupo', ['id' => 'cuotas', 'titulo' => 'Cuotas', 'items' => [
                ['Cobrar cuota', 'pagos.buscar', ['pagos.buscar', 'pagos.create'], 'cuotas.cobrar'],
                ['Cuotas del mes', 'cuotas.index', null, 'cuotas.ver'],
                ['Deudores', 'cuotas.deudores', null, 'cuotas.ver'],
                ['Recibos', 'pagos.index', ['pagos.index', 'pagos.show'], 'cuotas.ver'],
            ]])
            @include('partials.menu-grupo', ['id' => 'caja', 'titulo' => 'Caja', 'items' => [
                ['Movimientos', 'caja.index', null, 'caja.ver'],
                ['Cierre de caja', 'caja.cierres', null, 'caja.ver'],
            ]])
            @include('partials.menu-grupo', ['id' => 'seguros', 'titulo' => 'Seguros', 'items' => [
                ['Altas y bajas', 'seguros.index', ['seguros.index', 'seguros.listado'], 'seguros.ver'],
                ['Siniestros', 'siniestros.index', 'siniestros.', 'siniestros.ver'],
                ['Profesionales', 'profesionales.index', null, 'siniestros.ver|profesionales.gestionar'],
            ]])
            @include('partials.menu-grupo', ['id' => 'informes', 'titulo' => 'Informes', 'items' => [
                ['Todos los informes', 'informes.index', 'informes.', 'informes.ver'],
            ]])
            @include('partials.menu-grupo', ['id' => 'config', 'titulo' => 'Configuración', 'items' => [
                ['Actividades y categorías', 'actividades.index', null, 'config.actividades'],
                ['Valores de cuota', 'tarifas.index', null, 'config.tarifas'],
                ['Aseguradoras y pólizas', 'aseguradoras.index', null, 'config.aseguradoras'],
                ['Tipos de ingreso/egreso', 'caja.categorias', null, 'config.caja'],
                ['Usuarios y perfiles', 'usuarios.index', null, 'config.usuarios'],
                ['Importar padrón', 'importar.index', null, 'config.importar'],
                ['Copias de seguridad', 'respaldos.index', 'respaldos.', 'config.respaldos'],
                ['Datos del club', 'config.index', null, 'config.club'],
                ['Auditoría', 'auditoria.index', 'auditoria.', 'config.auditoria'],
            ]])
        </nav>
        <div class="usuario">
            {{ auth()->user()->name }} <small>({{ auth()->user()->rolNombre() }})</small><br>
            <a href="{{ route('mi-clave') }}">Mi contraseña</a> ·
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit">Salir</button></form>
        </div>
        <div class="sistema">
            <img src="{{ \App\Support\Marca::logoSistema() }}" alt="">
            <span>{{ \App\Support\Marca::SISTEMA }}<small>HB Tecnología · versión {{ \App\Support\Marca::VERSION }}</small></span>
        </div>
    </aside>

    <main class="contenido">
        @include('partials.alertas')
        @yield('contenido')
    </main>
</div>
<script src="{{ asset('js/app.js') }}?v=4"></script>
@stack('scripts')
</body>
</html>
