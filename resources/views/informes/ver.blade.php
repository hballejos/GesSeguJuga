@extends('layouts.app')
@section('titulo', $titulo)

@section('contenido')
<div class="encabezado">
    <div>
        <h1>{{ $titulo }}</h1>
        <span class="suave">{{ \App\Support\Marca::nombreClub() }}
            @if ($conPeriodo) · del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} @else · al {{ now()->format('d/m/Y') }} @endif</span>
    </div>
    <div class="acciones">
        <a class="btn sec" href="{{ route('informes.index') }}">Todos los informes</a>
        <button type="button" class="btn sec" onclick="window.print()">Imprimir / PDF</button>
        <a class="btn" href="{{ request()->fullUrlWithQuery(['formato' => 'excel']) }}">Excel</a>
    </div>
</div>

<form method="GET" class="filtros no-imprimir">
    @if ($conPeriodo)
        <div><label>Desde</label><input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}"></div>
        <div><label>Atajos</label>
            <span class="acciones">
                <a class="btn sec chico" href="?desde={{ now()->startOfMonth()->format('Y-m-d') }}&hasta={{ now()->endOfMonth()->format('Y-m-d') }}&agrupar={{ $agrupar }}">Este mes</a>
                <a class="btn sec chico" href="?desde={{ now()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d') }}&hasta={{ now()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d') }}&agrupar={{ $agrupar }}">Mes anterior</a>
                <a class="btn sec chico" href="?desde={{ now()->startOfYear()->format('Y-m-d') }}&hasta={{ now()->endOfYear()->format('Y-m-d') }}&agrupar={{ $agrupar }}">Este año</a>
            </span>
        </div>
    @endif
    @if (in_array($informe, ['jugadores', 'movimientos'], true))
        <div><label>Agrupar por</label>
            <select name="agrupar">
                <option value="categoria" @selected($agrupar === 'categoria')>Actividad y categoría</option>
                <option value="actividad" @selected($agrupar === 'actividad')>Solo actividad (disciplina)</option>
            </select></div>
    @endif
    <div><button class="btn sec">Ver</button></div>
</form>

@foreach ($tablas as $t)
    <div class="panel tabla-env" style="padding:0">
        <h2 style="padding:12px 16px 0">{{ $t['titulo'] }}</h2>
        <table>
            <thead><tr>
                @foreach ($t['columnas'] as $i => $c)
                    <th class="{{ isset($t['filas'][0][$i]) && is_numeric($t['filas'][0][$i]) ? 'num' : '' }}">{{ $c }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @forelse ($t['filas'] as $f)
                <tr>
                    @foreach ($f as $i => $v)
                        <td class="{{ is_numeric($v) ? 'num' : '' }}">{{ in_array($i, $t['pesos'] ?? [], true) ? pesos($v) : (is_float($v) ? number_format($v, 2, ',', '.') : $v) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($t['columnas']) }}" class="suave">Sin datos en este período.</td></tr>
            @endforelse
            </tbody>
            @if ($t['total'])
                <tfoot><tr>
                    @foreach ($t['total'] as $i => $v)
                        <td class="{{ is_numeric($v) ? 'num' : '' }}">{{ $v === '' ? '' : (in_array($i, $t['pesos'] ?? [], true) ? pesos($v) : $v) }}</td>
                    @endforeach
                </tr></tfoot>
            @endif
        </table>
        @if (! empty($t['nota']))<p class="ayuda" style="padding:0 16px 12px">{{ $t['nota'] }}</p>@endif
    </div>
@endforeach
@endsection
