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
            <a href="{{ route('inicio') }}" class="marca-club">
                @if ($logoClub = \App\Support\Marca::logoClub())
                    <img src="{{ $logoClub }}" alt="" class="marca-logo">
                @endif
                <span>{{ \App\Support\Marca::nombreClub() }}<small>{{ \App\Support\Marca::subtitulo() }}</small></span>
            </a>
            <button type="button" class="menu-movil" aria-label="Menú">☰</button>
        </div>
        @php($r = request()->route()?->getName() ?? '')
        <nav>
            <a href="{{ route('inicio') }}" class="{{ $r === 'inicio' ? 'activo' : '' }}">Inicio</a>
            <a href="{{ route('jugadores.index') }}" class="{{ str_starts_with($r, 'jugadores') ? 'activo' : '' }}">Jugadores</a>
            <a href="{{ route('consulta') }}" class="{{ $r === 'consulta' ? 'activo' : '' }}">Consulta por DNI</a>

            <div class="titulo">Cuotas</div>
            <a href="{{ route('pagos.buscar') }}" class="{{ in_array($r, ['pagos.buscar', 'pagos.create']) ? 'activo' : '' }}">Cobrar cuota</a>
            <a href="{{ route('cuotas.index') }}" class="{{ $r === 'cuotas.index' ? 'activo' : '' }}">Cuotas del mes</a>
            <a href="{{ route('cuotas.deudores') }}" class="{{ $r === 'cuotas.deudores' ? 'activo' : '' }}">Deudores</a>
            <a href="{{ route('pagos.index') }}" class="{{ in_array($r, ['pagos.index', 'pagos.show']) ? 'activo' : '' }}">Recibos</a>

            <div class="titulo">Caja</div>
            <a href="{{ route('caja.index') }}" class="{{ $r === 'caja.index' ? 'activo' : '' }}">Movimientos</a>
            <a href="{{ route('caja.cierres') }}" class="{{ $r === 'caja.cierres' ? 'activo' : '' }}">Cierre de caja</a>

            <div class="titulo">Seguros</div>
            <a href="{{ route('siniestros.index') }}" class="{{ str_starts_with($r, 'siniestros') ? 'activo' : '' }}">Siniestros</a>
            <a href="{{ route('profesionales.index') }}" class="{{ $r === 'profesionales.index' ? 'activo' : '' }}">Profesionales</a>

            @admin
                <div class="titulo">Configuración</div>
                <a href="{{ route('actividades.index') }}" class="{{ $r === 'actividades.index' ? 'activo' : '' }}">Actividades y categorías</a>
                <a href="{{ route('tarifas.index') }}" class="{{ $r === 'tarifas.index' ? 'activo' : '' }}">Valores de cuota</a>
                <a href="{{ route('aseguradoras.index') }}" class="{{ $r === 'aseguradoras.index' ? 'activo' : '' }}">Aseguradoras</a>
                <a href="{{ route('caja.categorias') }}" class="{{ $r === 'caja.categorias' ? 'activo' : '' }}">Tipos de ingreso/egreso</a>
                <a href="{{ route('usuarios.index') }}" class="{{ $r === 'usuarios.index' ? 'activo' : '' }}">Usuarios</a>
                <a href="{{ route('importar.index') }}" class="{{ $r === 'importar.index' ? 'activo' : '' }}">Importar padrón</a>
                <a href="{{ route('respaldos.index') }}" class="{{ $r === 'respaldos.index' ? 'activo' : '' }}">Copias de seguridad</a>
                <a href="{{ route('config.index') }}" class="{{ $r === 'config.index' ? 'activo' : '' }}">Datos del club</a>
            @endadmin
        </nav>
        <div class="usuario">
            {{ auth()->user()->name }} <small>({{ auth()->user()->rolNombre() }})</small><br>
            <a href="{{ route('mi-clave') }}">Mi contraseña</a> ·
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit">Salir</button></form>
        </div>
        <div class="sistema">
            <img src="{{ \App\Support\Marca::logoSistema() }}" alt="">
            <span>{{ \App\Support\Marca::SISTEMA }}<small>HB Tecnología</small></span>
        </div>
    </aside>

    <main class="contenido">
        @include('partials.alertas')
        @yield('contenido')
    </main>
</div>
<script src="{{ asset('js/app.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
