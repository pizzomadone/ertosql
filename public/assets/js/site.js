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
