/* /status/: ververst het overzicht elke minuut, en direct met de knop. */
(function () {
  'use strict';
  var rows = document.getElementById('stRows');
  var summary = document.getElementById('stSummary');
  var checked = document.getElementById('stChecked');
  var btn = document.getElementById('stRefresh');
  if (!rows) return;
  var url = new URL('data.php', location.href);
  var busy = false;

  function refresh(now) {
    if (busy) return;
    busy = true;
    btn.disabled = true;
    btn.textContent = 'Bezig…';
    var u = new URL(url);
    if (now) u.searchParams.set('nu', '1');
    fetch(u, { cache: 'no-store', headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) {
        rows.innerHTML = d.html;
        summary.textContent = d.summary;
        checked.textContent = d.checked_time;
        checked.setAttribute('datetime', d.checked_at);
      })
      .catch(function () {
        summary.textContent = 'Verversen lukte niet. Opnieuw over een minuut.';
      })
      .finally(function () {
        busy = false;
        btn.disabled = false;
        btn.textContent = 'Nu controleren';
      });
  }

  btn.hidden = false;
  btn.addEventListener('click', function () { refresh(true); });
  setInterval(function () { if (!document.hidden) refresh(false); }, 60000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(false); });
})();
