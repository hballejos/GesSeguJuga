@extends('layouts.app')
@section('titulo', 'Usuarios y perfiles')

@section('contenido')
<div class="encabezado">
    <div><h1>Usuarios y perfiles</h1>
        <span class="suave">Cada usuario tiene un perfil, y el perfil define qué puede ver y hacer.</span></div>
</div>

@if ($t = session('clave_temporal'))
    <div class="alerta ok">
        Contraseña temporal de <b>{{ $t['usuario'] }}</b> ({{ $t['email'] }}): <code style="font-size:16px">{{ $t['clave'] }}</code><br>
        Pasásela en persona o por WhatsApp. Se muestra <b>una sola vez</b>; al entrar el sistema le pide que elija una nueva.
    </div>
@endif

{{-- ---------- Usuarios ---------- --}}
<div class="panel tabla-env" style="padding:0">
    <h2 style="padding:12px 16px 0">Usuarios</h2>
    <table>
        <thead><tr><th>Nombre</th><th>Email</th><th>Perfil</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td>{{ $u->rolNombre() }}</td>
                <td>
                    @if ($u->activo)<span class="cartel ok">activo</span>@else<span class="cartel gris">inactivo</span>@endif
                    @if ($u->debe_cambiar_clave)<span class="cartel aviso">clave temporal</span>@endif
                    @if ($u->passkeys_count)<span class="cartel azul">huella en {{ $u->passkeys_count }} disp.</span>@endif
                </td>
                <td style="min-width:300px">
                    @if (! $u->esAdmin() || $soyAdmin)
                        <details>
                            <summary>Editar</summary>
                            <form method="POST" action="{{ route('usuarios.update', $u) }}">
                                @csrf @method('PUT')
                                <div class="campo"><label>Nombre</label><input type="text" name="name" value="{{ $u->name }}" required></div>
                                <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $u->email }}" required></div>
                                <div class="campo"><label>Perfil</label><select name="rol">
                                    @foreach ($perfiles as $p)
                                        @if (! $p->esAdmin() || $soyAdmin)<option value="{{ $p->clave }}" @selected($u->rol === $p->clave)>{{ $p->nombre }}</option>@endif
                                    @endforeach
                                </select></div>
                                <div class="campo"><label>Nueva contraseña (dejar vacío para no cambiar)</label><input type="password" name="password" autocomplete="new-password"></div>
                                <label class="check"><input type="checkbox" name="activo" value="1" @checked($u->activo)> Activo</label>
                                <div class="acciones" style="margin-top:6px"><button class="btn chico">Guardar</button></div>
                            </form>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('usuarios.blanquear', $u) }}" data-confirmar="¿Poner una contraseña temporal a {{ $u->name }}? La actual deja de funcionar." style="margin-top:6px">
                                    @csrf <button class="btn sec chico">Blanquear contraseña (temporal)</button>
                                </form>
                            @endif
                            @if ($u->passkeys_count)
                                <form method="POST" action="{{ route('usuarios.huellas.quitar', $u) }}" data-confirmar="¿Quitar el ingreso con huella de {{ $u->name }} en todos sus dispositivos? (por ejemplo si perdió el celular)" style="margin-top:6px">
                                    @csrf @method('DELETE') <button class="btn peligro chico">Quitar ingreso con huella</button>
                                </form>
                            @endif
                        </details>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="panel">
    <h2>Nuevo usuario</h2>
    <form method="POST" action="{{ route('usuarios.store') }}">
        @csrf
        <div class="fila">
            <div class="campo"><label>Nombre *</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="campo"><label>Email (usuario) *</label><input type="email" name="email" value="{{ old('email') }}" required></div>
            <div class="campo"><label>Perfil *</label><select name="rol">
                @foreach ($perfiles as $p)
                    @if (! $p->esAdmin() || $soyAdmin)<option value="{{ $p->clave }}" @selected(old('rol', 'administrativo') === $p->clave)>{{ $p->nombre }}</option>@endif
                @endforeach
            </select></div>
            <div class="campo"><label>Contraseña * (mín. 8)</label><input type="password" name="password" required autocomplete="new-password"></div>
        </div>
        <label class="check"><input type="checkbox" name="temporal" value="1" checked> Que la cambie la primera vez que entra</label>
        <div style="margin-top:8px"><button class="btn">Crear usuario</button></div>
    </form>
</div>

{{-- ---------- Perfiles ---------- --}}
<div class="encabezado" style="margin-top:24px"><div><h1 style="font-size:20px">Perfiles y permisos</h1>
    <span class="suave">@if ($soyAdmin) Marcá qué puede hacer cada perfil. @else Solo un Administrador puede cambiar los perfiles. @endif
        El perfil Administrador tiene siempre todos los permisos.</span></div></div>

@foreach ($perfiles as $p)
    <details class="panel">
        <summary style="font-weight:700;cursor:pointer">{{ $p->nombre }}
            <span class="suave" style="font-weight:400">· {{ $p->usuarios_count }} usuario(s) · {{ $p->esAdmin() ? 'todos los permisos' : count($p->permisosValidos()).' permisos' }}</span></summary>
        <form method="POST" action="{{ route('perfiles.update', $p) }}" style="margin-top:10px">
            @csrf @method('PUT')
            <fieldset @disabled($p->esAdmin() || ! $soyAdmin) style="border:0;padding:0;margin:0">
                <div class="campo" style="max-width:320px"><label>Nombre del perfil</label><input type="text" name="nombre" value="{{ $p->nombre }}" required></div>
                @include('config._permisos', ['marcados' => $p->permisosValidos(), 'grupo' => 'p'.$p->id])
                @if ($soyAdmin && ! $p->esAdmin())
                    <div class="acciones" style="margin-top:10px"><button class="btn chico">Guardar permisos</button></div>
                @endif
            </fieldset>
        </form>
        @if ($soyAdmin && ! $p->sistema)
            <form method="POST" action="{{ route('perfiles.destroy', $p) }}" data-confirmar="¿Eliminar el perfil {{ $p->nombre }}?" style="margin-top:6px">
                @csrf @method('DELETE') <button class="btn peligro chico">Eliminar perfil</button>
            </form>
        @endif
    </details>
@endforeach

@if ($soyAdmin)
    <details class="panel">
        <summary style="font-weight:700;cursor:pointer">+ Nuevo perfil</summary>
        <form method="POST" action="{{ route('perfiles.store') }}" style="margin-top:10px">
            @csrf
            <div class="campo" style="max-width:320px"><label>Nombre del perfil *</label><input type="text" name="nombre" required placeholder="Tesorería, Coordinador de hockey..."></div>
            @include('config._permisos', ['marcados' => [], 'grupo' => 'nuevo'])
            <div class="acciones" style="margin-top:10px"><button class="btn chico">Crear perfil</button></div>
        </form>
    </details>
@endif
@endsection
