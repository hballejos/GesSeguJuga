<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ cfg('nombre_club', 'Club') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <meta name="theme-color" content="#16263d">
</head>
<body>
<div class="movil">
    <p><a href="{{ route('consulta') }}">← Volver a la consulta</a></p>
    @include('partials.alertas')
    @yield('contenido')
</div>
</body>
</html>
