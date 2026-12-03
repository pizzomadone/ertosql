// Comportamenti comuni a tutte le pagine (nessun JavaScript in linea per la CSP).
(function () {
  // Select che inviano il form quando cambiano
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  // Form che chiedono conferma prima dell'invio
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Chiude il menu utente cliccando fuori
  document.addEventListener('click', function (ev) {
    document.querySelectorAll('details.user-menu[open], details.lang-menu[open]').forEach(function (d) {
      if (!d.contains(ev.target)) d.removeAttribute('open');
    });
  });

  // Mostra/nasconde i campi MySQL nell'installazione
  var driver = document.querySelectorAll('input[name="driver"]');
  if (driver.length) {
    var sync = function () {
      var mysql = document.querySelector('input[name="driver"]:checked').value === 'mysql';
      document.querySelectorAll('[data-mysql-only]').forEach(function (el) { el.hidden = !mysql; });
    };
    driver.forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  }

  // Dati del titolare nella pagina privacy: non sono nell'HTML, arrivano dal
  // server solo quando una persona preme il pulsante (vedi App\Legal)
  var pageReady = Date.now();
  document.querySelectorAll('form[data-reveal-contact]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      // invii simulati da altri script: ignorati
      if (!ev.isTrusted) return;
      if (!window.fetch || !window.FormData) { form.submit(); return; }
      var btn = form.querySelector('button');
      var out = form.parentNode.querySelector('[data-contact-out]');
      if (btn) btn.disabled = true;
      var fail = function () {
        if (btn) btn.disabled = false;
        if (out) out.textContent = form.getAttribute('data-error') || '';
      };
      var load = function () {
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error('denied'); return j; }); })
          .then(function (j) {
            var dl = document.createElement('dl');
            dl.className = 'legal-contact-data';
            j.rows.forEach(function (row) {
              var dt = document.createElement('dt');
              dt.textContent = row[0];
              var dd = document.createElement('dd');
              if (row[2] === 'email') {
                var a = document.createElement('a');
                a.href = 'mailto:' + row[1];
                a.textContent = row[1];
                dd.appendChild(a);
              } else {
                dd.textContent = row[1];
              }
              dl.appendChild(dt);
              dl.appendChild(dd);
            });
            if (out) { out.textContent = ''; out.appendChild(dl); }
            form.remove();
          })
          .catch(fail);
      };
      // il server rifiuta le richieste fatte nel primo secondo dopo il caricamento
      setTimeout(load, Math.max(0, 1300 - (Date.now() - pageReady)));
    });
  });

  // Copia negli appunti: <button data-copy="testo">
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var done = function () {
        var old = btn.textContent;
        btn.textContent = btn.getAttribute('data-copied') || '✓';
        setTimeout(function () { btn.textContent = old; }, 1600);
      };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () {});
    });
  });
})();
