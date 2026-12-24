// Bezoekersteller: telt deze browser hooguit één keer per dag mee.
// In de browser staat alleen de datum van de laatste telling; er gaat geen informatie over de bezoeker mee.
(function () {
  'use strict';
  var el = document.getElementById('bezoekers');
  if (!el || !window.fetch) return;

  var KEY = 'bezoek-geteld';
  var now = new Date();
  var today = now.getFullYear() + '-' + (now.getMonth() + 1) + '-' + now.getDate();
  try {
    if (localStorage.getItem(KEY) === today) return;
    localStorage.setItem(KEY, today);
  } catch (e) {
    return; // Zonder opslag zou elke pagina opnieuw tellen.
  }

  fetch(el.getAttribute('data-teller'), { method: 'POST', headers: { 'X-Bezoek-Teller': '1' } })
    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
    .then(function (d) { el.textContent = Number(d.count).toLocaleString('nl-NL'); })
    .catch(function () { try { localStorage.removeItem(KEY); } catch (e) { /* volgende pagina opnieuw */ } });
})();
