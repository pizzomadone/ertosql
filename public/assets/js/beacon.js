// Statistiche anonime: completa la visita registrata dal server con dati che
// solo il browser conosce (schermo, fuso orario, tema, velocità di caricamento)
// e, quando si lascia la pagina, con il tempo di attività e lo scorrimento.
// Nessun cookie, nessun identificativo salvato nel browser.
(function () {
  var script = document.currentScript;
  if (!script) return;
  var token = script.getAttribute('data-t');
  var endpoint = script.getAttribute('data-u');
  if (!token || !endpoint) return;
  // Chi chiede di non essere tracciato invia solo la visita di base
  if (navigator.globalPrivacyControl === true || navigator.doNotTrack === '1' || window.doNotTrack === '1') return;

  function send(data) {
    data.t = token;
    var body = JSON.stringify(data);
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(endpoint, new Blob([body], { type: 'text/plain' }))) return;
    } catch (e) { /* si prova con fetch */ }
    try {
      fetch(endpoint, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'text/plain' } });
    } catch (e) { /* niente da fare */ }
  }

  function firstReport() {
    var data = {
      sw: screen.width,
      sh: screen.height,
      vw: window.innerWidth,
      dpr: window.devicePixelRatio || 1,
      dark: window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 1 : 0,
      touch: (navigator.maxTouchPoints || 0) > 0 ? 1 : 0
    };
    try { data.tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* vecchi browser */ }
    var conn = navigator.connection;
    if (conn && conn.effectiveType) data.conn = conn.effectiveType;
    var nav = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
    if (nav) data.load = Math.round(nav.loadEventEnd || nav.domContentLoadedEventEnd || 0);

    // Client hints: versione vera del sistema (es. Windows 11) e modello del telefono
    var ua = navigator.userAgentData;
    if (ua && ua.getHighEntropyValues) {
      var done = false;
      var finish = function (v) {
        if (done) return;
        done = true;
        if (v) {
          if (v.platform) data.pf = v.platform;
          if (v.platformVersion) data.pv = v.platformVersion;
          if (v.model) data.model = v.model;
        }
        send(data);
      };
      ua.getHighEntropyValues(['platformVersion', 'model']).then(finish, function () { finish(null); });
      setTimeout(function () { finish(null); }, 1500);
    } else {
      send(data);
    }
  }

  if (document.readyState === 'complete') setTimeout(firstReport, 0);
  else window.addEventListener('load', function () { setTimeout(firstReport, 0); });

  // Tempo di attività: secondi con la pagina visibile e un'interazione nell'ultimo minuto
  var active = 0;
  var lastInput = Date.now();
  var maxScroll = 0;
  var sentActive = -1;
  var touchInput = function () { lastInput = Date.now(); };
  ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchstart'].forEach(function (ev) {
    window.addEventListener(ev, touchInput, { passive: true });
  });
  var measureScroll = function () {
    var doc = document.documentElement;
    var full = Math.max(doc.scrollHeight, document.body ? document.body.scrollHeight : 0);
    var seen = (window.scrollY || doc.scrollTop || 0) + window.innerHeight;
    var pct = full > 0 ? Math.min(100, Math.round(seen / full * 100)) : 100;
    if (pct > maxScroll) maxScroll = pct;
  };
  window.addEventListener('scroll', function () { touchInput(); measureScroll(); }, { passive: true });
  window.addEventListener('load', measureScroll);
  measureScroll();

  setInterval(function () {
    if (document.visibilityState === 'visible' && Date.now() - lastInput < 60000) active++;
  }, 1000);

  var report = function () {
    if (active === sentActive) return;
    sentActive = active;
    measureScroll();
    send({ e: active, s: maxScroll });
  };
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') report();
  });
  window.addEventListener('pagehide', report);
})();
