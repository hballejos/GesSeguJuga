// GesSeguJuga – comportamiento mínimo de las pantallas
document.addEventListener('DOMContentLoaded', function () {

  // Menú en celulares
  var btnMenu = document.querySelector('.menu-movil');
  if (btnMenu) btnMenu.addEventListener('click', function () {
    document.querySelector('.lateral').classList.toggle('abierto');
  });

  // Confirmación antes de acciones delicadas: <form data-confirmar="¿Seguro?">
  document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirmar'))) e.preventDefault();
    });
  });

  // Categorías que dependen de la actividad elegida
  // <select data-actividad="grupo1"> ... <select data-categorias="grupo1"> con <option data-act="ID">
  document.querySelectorAll('select[data-actividad]').forEach(function (selAct) {
    var grupo = selAct.getAttribute('data-actividad');
    var selCat = document.querySelector('select[data-categorias="' + grupo + '"]');
    if (!selCat) return;
    var filtrar = function () {
      var act = selAct.value;
      selCat.querySelectorAll('option[data-act]').forEach(function (o) {
        var visible = !act || o.getAttribute('data-act') === act;
        o.hidden = !visible; o.disabled = !visible;
        if (!visible && o.selected) selCat.value = '';
      });
    };
    selAct.addEventListener('change', filtrar);
    filtrar();
  });

  // Tarifas: mostrar campos según "aplica a"
  var aplica = document.querySelector('select[name="aplica"]');
  if (aplica) {
    var mostrar = function () {
      document.querySelectorAll('[data-aplica]').forEach(function (el) {
        el.style.display = el.getAttribute('data-aplica') === aplica.value ? '' : 'none';
      });
    };
    aplica.addEventListener('change', mostrar);
    mostrar();
  }

  // Cobro: total en vivo y botones "pagar todo"
  var formCobro = document.getElementById('form-cobro');
  if (formCobro) {
    var inputs = formCobro.querySelectorAll('input[data-saldo]');
    var totalEl = document.getElementById('total-cobro');
    var fmt = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' });
    var recalcular = function () {
      var t = 0;
      inputs.forEach(function (i) { t += parseFloat(i.value || 0) || 0; });
      totalEl.textContent = fmt.format(t);
    };
    inputs.forEach(function (i) { i.addEventListener('input', recalcular); });
    formCobro.querySelectorAll('[data-llenar]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = document.getElementById(b.getAttribute('data-llenar'));
        i.value = i.getAttribute('data-saldo'); recalcular();
      });
    });
    var todo = document.getElementById('pagar-todo');
    if (todo) todo.addEventListener('click', function () {
      inputs.forEach(function (i) { i.value = i.getAttribute('data-saldo'); }); recalcular();
    });
    var medio = formCobro.querySelectorAll('input[name="medio"]');
    var ref = document.getElementById('campo-referencia');
    var verRef = function () {
      var m = formCobro.querySelector('input[name="medio"]:checked');
      ref.style.display = (m && m.value === 'transferencia') ? '' : 'none';
    };
    medio.forEach(function (r) { r.addEventListener('change', verRef); });
    verRef(); recalcular();
  }

  // Datos del club: mostrar los selectores de color solo con "Colores propios"
  var propios = document.querySelector('[data-colores-propios]');
  if (propios) {
    var verPropios = function () {
      var el = document.querySelector('input[name="paleta"]:checked');
      propios.style.display = (el && el.value === 'propia') ? '' : 'none';
    };
    document.querySelectorAll('input[name="paleta"]').forEach(function (r) { r.addEventListener('change', verPropios); });
    verPropios();
  }

  // Foto del jugador con la cámara (PC o celular): <button data-camara="url para subir">
  document.querySelectorAll('[data-camara]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        alert('Este navegador no permite usar la cámara. Usá "Subir foto".'); return;
      }
      var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      var fondo = document.createElement('div'); fondo.className = 'camara-fondo';
      fondo.innerHTML = '<div class="camara-caja"><h3>Sacar foto</h3><video autoplay playsinline muted></video><canvas hidden></canvas>' +
        '<div class="acciones"><button type="button" class="btn" data-a="sacar">Sacar foto</button>' +
        '<button type="button" class="btn" data-a="usar" hidden>Usar esta foto</button>' +
        '<button type="button" class="btn sec" data-a="otra" hidden>Sacar otra</button>' +
        '<button type="button" class="btn sec" data-a="cerrar">Cancelar</button></div>' +
        '<p class="ayuda" data-a="msg">Mirá a la cámara y tocá "Sacar foto".</p></div>';
      document.body.appendChild(fondo);
      var video = fondo.querySelector('video'), canvas = fondo.querySelector('canvas'), flujo = null;
      var b = function (n) { return fondo.querySelector('[data-a="' + n + '"]'); };
      var cerrar = function () { if (flujo) flujo.getTracks().forEach(function (t) { t.stop(); }); fondo.remove(); };
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false })
        .then(function (s) { flujo = s; video.srcObject = s; })
        .catch(function () { b('msg').textContent = 'No se pudo abrir la cámara. Revisá que el navegador tenga permiso para usarla.'; b('sacar').hidden = true; });
      b('cerrar').onclick = cerrar;
      b('sacar').onclick = function () {
        canvas.width = video.videoWidth; canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        video.hidden = true; canvas.hidden = false; b('sacar').hidden = true; b('usar').hidden = false; b('otra').hidden = false;
      };
      b('otra').onclick = function () { video.hidden = false; canvas.hidden = true; b('sacar').hidden = false; b('usar').hidden = true; b('otra').hidden = true; };
      b('usar').onclick = function () {
        b('usar').disabled = true; b('msg').textContent = 'Guardando…';
        canvas.toBlob(function (blob) {
          var datos = new FormData(); datos.append('foto', blob, 'camara.jpg');
          fetch(boton.getAttribute('data-camara'), { method: 'POST', body: datos, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function () { cerrar(); location.reload(); })
            .catch(function () { b('usar').disabled = false; b('msg').textContent = 'No se pudo guardar la foto. Probá de nuevo.'; });
        }, 'image/jpeg', 0.9);
      };
    });
  });

  // Caja: categorías según ingreso/egreso
  var tipoMov = document.querySelector('select[name="tipo"][data-filtra-categorias]');
  if (tipoMov) {
    var selC = document.querySelector('select[name="caja_categoria_id"]');
    var filtrarC = function () {
      selC.querySelectorAll('option[data-tipo]').forEach(function (o) {
        var v = o.getAttribute('data-tipo') === tipoMov.value;
        o.hidden = !v; o.disabled = !v;
        if (!v && o.selected) selC.value = '';
      });
    };
    tipoMov.addEventListener('change', filtrarC); filtrarC();
  }

  // Buscador de jugadores con autocompletar: <input data-buscar-jugador data-destino="idHidden">
  document.querySelectorAll('input[data-buscar-jugador]').forEach(function (inp) {
    var destino = document.getElementById(inp.getAttribute('data-destino'));
    var lista = document.createElement('div');
    lista.className = 'panel'; lista.style.cssText = 'position:absolute;z-index:30;padding:4px;margin:2px 0 0;max-height:260px;overflow:auto;display:none';
    inp.parentNode.style.position = 'relative'; inp.parentNode.appendChild(lista);
    var t;
    inp.addEventListener('input', function () {
      clearTimeout(t); destino.value = '';
      if (inp.value.trim().length < 2) { lista.style.display = 'none'; return; }
      t = setTimeout(function () {
        fetch(inp.getAttribute('data-url') + '?q=' + encodeURIComponent(inp.value.trim()), { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (items) {
            lista.innerHTML = '';
            if (!items.length) { lista.innerHTML = '<div class="suave" style="padding:6px">Sin resultados</div>'; }
            items.forEach(function (it) {
              var a = document.createElement('a'); a.href = '#'; a.textContent = it.texto;
              a.style.cssText = 'display:block;padding:6px 8px';
              a.addEventListener('click', function (e) {
                e.preventDefault(); inp.value = it.texto; destino.value = it.id; lista.style.display = 'none';
              });
              lista.appendChild(a);
            });
            lista.style.display = 'block';
          });
      }, 250);
    });
  });

  // Marcar todos: <input type="checkbox" data-todos="grupo"> marca los <input data-grupo="grupo">
  // y <span data-contador="form-id"> muestra cuántos hay marcados en ese formulario
  var contar = function () {
    document.querySelectorAll('[data-contador]').forEach(function (s) {
      var f = document.getElementById(s.getAttribute('data-contador'));
      if (f) s.textContent = f.querySelectorAll('input[data-grupo]:checked').length;
    });
  };
  document.querySelectorAll('input[data-todos]').forEach(function (t) {
    t.addEventListener('change', function () {
      document.querySelectorAll('input[data-grupo="' + t.getAttribute('data-todos') + '"]').forEach(function (c) { c.checked = t.checked; });
      contar();
    });
  });
  document.querySelectorAll('input[data-grupo]').forEach(function (c) { c.addEventListener('change', contar); });
  contar();

  // Menú: los grupos recuerdan si quedaron abiertos o cerrados (el de la pantalla actual siempre abre)
  var guardado = {};
  try { guardado = JSON.parse(localStorage.getItem('menu-grupos') || '{}'); } catch (e) {}
  document.querySelectorAll('details.grupo[data-menu]').forEach(function (d) {
    var id = d.getAttribute('data-menu');
    if (!d.hasAttribute('data-activo') && guardado[id] !== undefined) d.open = guardado[id];
    d.addEventListener('toggle', function () {
      guardado[id] = d.open;
      try { localStorage.setItem('menu-grupos', JSON.stringify(guardado)); } catch (e) {}
    });
  });
});
