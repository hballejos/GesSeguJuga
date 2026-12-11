{{-- Cabecera común: estilos, colores del club, íconos y app instalable. Uso: @include('partials.head') --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v=5">
<style>{!! \App\Support\Marca::css() !!}</style>
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
<meta name="theme-color" content="{{ \App\Support\Marca::colores()['lateral'] }}">
<meta name="application-name" content="{{ \App\Support\Marca::SISTEMA }}">
<meta name="apple-mobile-web-app-title" content="{{ \App\Support\Marca::SISTEMA }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}?v=2">
<link rel="apple-touch-icon" href="{{ asset('img/icono-192.png') }}?v=2">
