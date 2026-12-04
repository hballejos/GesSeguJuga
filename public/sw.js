// Service worker mínimo: permite instalar la consulta como app.
// No guarda datos de jugadores en el teléfono: siempre consulta al servidor.
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function (e) {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(
    fetch(e.request).catch(function () {
      return new Response(
        '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
        '<body style="font-family:system-ui;padding:24px;text-align:center"><h2>Sin conexión</h2>' +
        '<p>Revisá tu conexión a internet y volvé a intentar.</p></body>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
      );
    })
  );
});
