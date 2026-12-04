@extends('layouts.app')
@section('titulo', 'Usuarios')

@section('contenido')
<div class="encabezado"><h1>Usuarios</h1></div>

<div class="alerta aviso">
    <b>Administrador:</b> puede todo. <b>Administrativo:</b> carga y cobra, pero no configura ni elimina/anula.
    <b>Consulta (celular):</b> solo puede buscar por DNI si el jugador tiene seguro y si debe cuota.
</div>

<div class="panel">
    <h2>Nuevo usuario</h2>
    <form method="POST" action="{{ route('usuarios.store') }}">
        @csrf
        <div class="fila">
            <div class="campo"><label>Nombre *</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="campo"><label>Email (usuario) *</label><input type="email" name="email" value="{{ old('email') }}" required></div>
            <div class="campo"><label>Perfil *</label><select name="rol">
                @foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('rol', 'administrativo') === $k)>{{ $v }}</option>@endforeach
            </select></div>
            <div class="campo"><label>Contraseña * (mín. 8)</label><input type="password" name="password" required autocomplete="new-password"></div>
        </div>
        <button class="btn">Crear usuario</button>
    </form>
</div>

<div class="panel tabla-env" style="padding:0">
    <table>
        <thead><tr><th>Nombre</th><th>Email</th><th>Perfil</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td>{{ $u->rolNombre() }}</td>
                <td>@if ($u->activo)<span class="cartel ok">activo</span>@else<span class="cartel gris">inactivo</span>@endif</td>
                <td style="min-width:280px">
                    <details>
                        <summary>Editar</summary>
                        <form method="POST" action="{{ route('usuarios.update', $u) }}">
                            @csrf @method('PUT')
                            <div class="campo"><label>Nombre</label><input type="text" name="name" value="{{ $u->name }}" required></div>
                            <div class="campo"><label>Email</label><input type="email" name="email" value="{{ $u->email }}" required></div>
                            <div class="campo"><label>Perfil</label><select name="rol">
                                @foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected($u->rol === $k)>{{ $v }}</option>@endforeach
                            </select></div>
                            <div class="campo"><label>Nueva contraseña (dejar vacío para no cambiar)</label><input type="password" name="password" autocomplete="new-password"></div>
                            <label class="check"><input type="checkbox" name="activo" value="1" @checked($u->activo)> Activo</label>
                            <button class="btn chico" style="margin-top:6px">Guardar</button>
                        </form>
                    </details>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
