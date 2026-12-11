{{-- Uso: @include('partials.seguro', ['s' => $jugador->resumenSeguro()]) --}}
<span class="cartel {{ $s['clase'] }}" @if ($s['detalle']) title="{{ $s['detalle'] }}" @endif>{{ $s['texto'] }}</span>
