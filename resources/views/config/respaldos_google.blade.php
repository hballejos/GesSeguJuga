@extends('layouts.app')
@section('titulo', 'Conectar Google Drive')

@section('contenido')
<div class="encabezado">
    <div><h1>Conectar Google Drive</h1><span class="suave">Tres pasos, sin instalar nada.</span></div>
    <div class="acciones"><a class="btn sec" href="{{ route('respaldos.index') }}">Cancelar</a></div>
</div>

<div class="panel conectar-google">
    <ol class="pasos">
        <li>Abrí <a href="{{ $url }}" target="_blank" rel="noopener"><b>{{ preg_replace('#^https?://(www\.)?#', '', $url) }}</b></a>
            (en esta compu o en el celular) e iniciá sesión con la <b>cuenta de Google del club</b>.</li>
        <li>Escribí este código:
            <div class="codigo-google" id="codigo">{{ $codigo }}</div>
            <button type="button" class="btn sec chico" id="copiar">Copiar código</button>
            <a class="btn chico" href="{{ $url }}" target="_blank" rel="noopener">Abrir Google</a>
        </li>
        <li>Aceptá el permiso de "Gestión de Clubes" (solo puede ver los archivos que crea el sistema). Esta pantalla se actualiza sola.</li>
    </ol>
    <p id="estado" class="alerta aviso" style="margin-bottom:0">Esperando que aceptes en Google… (el código vence en {{ $minutos }} minutos)</p>
    <p id="reintentar" style="display:none;margin-top:10px"><a class="btn" href="{{ route('respaldos.google') }}">Pedir un código nuevo</a></p>
</div>
@endsection

@push('scripts')
<script>
  (function () {
    var estado = document.getElementById('estado'), intervalo = {{ (int) $intervalo }} * 1000, fin = false;
    document.getElementById('copiar').addEventListener('click', function () {
      var t = document.getElementById('codigo').textContent.trim();
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { estado.textContent = 'Código copiado. Pegalo en Google.'; });
    });
    var token = document.querySelector('meta[name="csrf-token"]');
    var preguntar = function () {
      if (fin) return;
      fetch('{{ route('respaldos.google.verificar') }}', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.estado === 'ok') { fin = true; estado.className = 'alerta ok'; estado.textContent = '¡Conectado! Volviendo…'; location.href = d.redirect; return; }
        if (d.estado === 'pendiente' || d.estado === 'lento') {
          if (d.estado === 'lento') intervalo += 5000;
          setTimeout(preguntar, intervalo); return;
        }
        fin = true; estado.className = 'alerta mal'; estado.textContent = d.mensaje || 'No se pudo conectar.';
        document.getElementById('reintentar').style.display = 'block';
      }).catch(function () { setTimeout(preguntar, intervalo * 2); });
    };
    setTimeout(preguntar, intervalo);
  })();
</script>
@endpush
