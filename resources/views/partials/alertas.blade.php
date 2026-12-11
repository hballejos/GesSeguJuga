@if (session('aviso'))
    <div class="alerta aviso">{{ session('aviso') }}</div>
@endif
@if (session('ok'))
    <div class="alerta ok">{{ session('ok') }}</div>
@endif
@if (session('error'))
    <div class="alerta mal">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alerta mal">
        Revisá los datos:
        <ul>
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif
