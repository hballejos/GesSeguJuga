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
});
