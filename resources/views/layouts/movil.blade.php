<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head')
    <title>@yield('titulo') · {{ \App\Support\Marca::nombreClub() }}</title>
</head>
<body>
<div class="movil">
    <p><a href="{{ route('consulta') }}">← Volver a la consulta</a></p>
    @include('partials.alertas')
    @yield('contenido')
</div>
@stack('scripts')
</body>
</html>
