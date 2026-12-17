/* Ingreso con huella (llaves de acceso / WebAuthn). Sin librerías. */
(function () {
  function aB64u(buf) {
    var b = new Uint8Array(buf), s = '';
    for (var i = 0; i < b.length; i++) s += String.fromCharCode(b[i]);
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function deB64u(t) {
    t = t.replace(/-/g, '+').replace(/_/g, '/');
    while (t.length % 4) t += '=';
    var s = atob(t), b = new Uint8Array(s.length);
    for (var i = 0; i < s.length; i++) b[i] = s.charCodeAt(i);
    return b.buffer;
  }
  function token() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : (document.querySelector('input[name="_token"]') || {}).value;
  }
  function post(url, datos) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token()},
      body: JSON.stringify(datos || {})
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) throw new Error(j.error || j.message || ('Error ' + r.status));
        return j;
      });
    });
  }
  function mensaje(el, texto, error) {
    if (!el) { if (error) alert(texto); return; }
    el.textContent = texto; el.hidden = !texto;
    el.className = 'alerta ' + (error ? 'mal' : 'ok');
  }
  function explicar(e) {
    if (e && e.name === 'NotAllowedError') return 'Se canceló o se venció el tiempo. Probá de nuevo.';
    if (e && e.name === 'InvalidStateError') return 'Este dispositivo ya está registrado.';
    if (e && e.name === 'SecurityError') return 'El ingreso con huella necesita la dirección segura (https) del sistema.';
    return (e && e.message) || 'No se pudo completar.';
  }
  var soportado = !!(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);

  // Botón "Ingresar con huella" (pantalla de ingreso)
  var btnIn = document.querySelector('[data-huella-ingresar]');
  if (btnIn) {
    var avisoIn = document.getElementById('huella-aviso');
    if (!soportado) { btnIn.hidden = true; } else {
      btnIn.addEventListener('click', function () {
        mensaje(avisoIn, '');
        btnIn.disabled = true;
        post(btnIn.getAttribute('data-opciones')).then(function (o) {
          return navigator.credentials.get({publicKey: {
            challenge: deB64u(o.challenge), rpId: o.rpId, timeout: o.timeout,
            userVerification: o.userVerification, allowCredentials: []
          }});
        }).then(function (c) {
          return post(btnIn.getAttribute('data-huella-ingresar'), {
            id: c.id,
            clientDataJSON: aB64u(c.response.clientDataJSON),
            authenticatorData: aB64u(c.response.authenticatorData),
            signature: aB64u(c.response.signature),
            userHandle: c.response.userHandle ? aB64u(c.response.userHandle) : null
          });
        }).then(function (r) { location.href = r.ir; })
          .catch(function (e) { mensaje(avisoIn, explicar(e), true); btnIn.disabled = false; });
      });
    }
  }

  // Registrar este dispositivo (Mi contraseña)
  var form = document.querySelector('[data-huella-registrar]');
  if (form) {
    var avisoReg = document.getElementById('huella-aviso-registro');
    if (!soportado) {
      form.hidden = true;
      mensaje(avisoReg, 'Este navegador no permite ingresar con huella, o el sistema no se abrió con https.', true);
    } else {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var boton = form.querySelector('button');
        boton.disabled = true;
        mensaje(avisoReg, '');
        post(form.getAttribute('data-opciones')).then(function (o) {
          o.challenge = deB64u(o.challenge);
          o.user.id = deB64u(o.user.id);
          o.excludeCredentials = (o.excludeCredentials || []).map(function (x) { return {type: x.type, id: deB64u(x.id)}; });
          return navigator.credentials.create({publicKey: o});
        }).then(function (c) {
          return post(form.getAttribute('data-huella-registrar'), {
            nombre: form.querySelector('[name="nombre"]').value,
            clientDataJSON: aB64u(c.response.clientDataJSON),
            attestationObject: aB64u(c.response.attestationObject)
          });
        }).then(function () { location.reload(); })
          .catch(function (e) { mensaje(avisoReg, explicar(e), true); boton.disabled = false; });
      });
    }
  }
})();
