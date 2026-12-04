{{-- Uso: @include('partials.seguro', ['tiene' => true|false]) --}}
@if ($tiene)
    <span class="cartel ok">CON SEGURO</span>
@else
    <span class="cartel mal">SIN SEGURO</span>
@endif
