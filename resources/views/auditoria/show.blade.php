@extends('layouts.app')
@section('titulo', 'Auditoría')

@section('contenido')
<div class="encabezado">
    <h1>Registro de auditoría #{{ $r->id }}</h1>
    <div class="acciones"><a class="btn sec" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('auditoria.index') }}">Volver</a></div>
</div>

<div class="panel">
    <div class="fila">
        <div class="dato"><b>Fecha y hora</b>{{ $r->created_at->format('d/m/Y H:i:s') }}</div>
        <div class="dato"><b>Usuario</b>{{ $r->usuario ?? '—' }}@if ($r->user_id && ! $r->user) <span class="suave">(usuario eliminado)</span>@endif</div>
        <div class="dato"><b>Módulo</b>{{ $r->modulo ?? '—' }}</div>
        <div class="dato"><b>Acción</b>{{ $r->accionNombre() }}</div>
    </div>
    <div class="dato"><b>Detalle</b>{{ $r->descripcion }}</div>
    <div class="fila">
        <div class="dato"><b>Desde la IP</b>{{ $r->ip ?? '—' }}</div>
        <div class="dato"><b>Navegador / equipo</b><span class="suave">{{ $r->agente ?? '—' }}</span></div>
        @if ($r->jugador_id)
            <div class="dato"><b>Jugador</b>
                @if (\App\Models\Jugador::whereKey($r->jugador_id)->exists())
                    <a href="{{ route('jugadores.show', $r->jugador_id) }}#historial">Ver ficha e historial</a>
                @else
                    <span class="suave">eliminado</span>
                @endif
            </div>
        @endif
    </div>
</div>

@if ($r->cambios)
<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
        <tbody>
        @foreach ($r->cambios as $campo => $v)
            <tr><td><b>{{ str_replace('_', ' ', $campo) }}</b></td><td>{{ $v[0] ?? '—' }}</td><td>{{ $v[1] ?? '—' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
