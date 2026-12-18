/* Learning Agility Scan: telt per dimensie op, draait vraag 5, 9 en 20 om. Alles blijft in de browser. */
(function () {
  'use strict';
  var form = document.getElementById('laForm');
  if (!form) return;

  var TOTAL = 25;
  var REVERSE = { 5: true, 9: true, 20: true };
  var DIMS = [
    { key: 'mental', name: 'Mental agility', qs: [1, 6, 8, 9, 12, 20],
      text: 'Bij een hoge mate van mentale wendbaarheid is er sprake van een open perspectief en worden nieuwe ideeën als uitdagend en leerzaam ervaren. Complexe vraagstukken zijn plezierig en problemen worden actief geanalyseerd.' },
    { key: 'people', name: 'People agility', qs: [2, 14, 19, 22, 23, 25],
      text: 'Het vermogen om makkelijk contact te leggen en interpersoonlijke relaties aan te gaan door de ander serieus te nemen. Wie hoog scoort, staat open voor andere culturen en diversiteit en wil graag begrijpen wat iemand anders bedoelt.' },
    { key: 'change', name: 'Change agility', qs: [4, 5, 7, 11, 13, 16],
      text: 'Wie hoog scoort, heeft een grote mate van nieuwsgierigheid, een passie voor nieuwe ervaringen en is intrinsiek gemotiveerd om nieuwe ontwikkelingen te onderzoeken en te verkennen.' },
    { key: 'results', name: 'Results agility', qs: [3, 10, 15, 17, 18, 21, 24],
      text: 'Zegt iets over de behoefte om succesvol te zijn, de mate waarin resultaten worden geleverd, de persoonlijke drive, het kunnen omgaan met stress en de zelfverzekerdheid.' }
  ];
  var STORE = 'la-scan-v1';

  var status = document.getElementById('laStatus');
  var result = document.getElementById('laResult');
  var dimsBox = document.getElementById('laDims');
  var naam = document.getElementById('laNaam');
  var reflect = Array.prototype.slice.call(document.querySelectorAll('.la-reflect textarea'));

  function answers() {
    var a = {};
    for (var q = 1; q <= TOTAL; q++) {
      var el = form.querySelector('input[name="q' + q + '"]:checked');
      if (el) a[q] = parseInt(el.value, 10);
    }
    return a;
  }
  function count(a) { return Object.keys(a).length; }
  function level(score) {
    if (score <= 18) return { label: 'Gering', cls: 'is-low' };
    if (score <= 24) return { label: 'Gemiddeld', cls: 'is-mid' };
    return { label: 'Hoog', cls: 'is-high' };
  }
  function scores(a) {
    return DIMS.map(function (d) {
      var s = 0;
      d.qs.forEach(function (q) { s += REVERSE[q] ? 6 - a[q] : a[q]; });
      return { dim: d, score: s, max: d.qs.length * 5, min: d.qs.length, level: level(s) };
    });
  }

  // Teller: één keer per ingevuld formulier (opnieuw na "Opnieuw beginnen" of een nieuw bezoek).
  var counted = false;
  var countEl = document.getElementById('laCount');
  function showCount(n) {
    if (!countEl || typeof n !== 'number') return;
    countEl.textContent = (n === 1 ? '1' : n.toLocaleString('nl-NL')) + ' keer ingevuld';
  }
  function countOnce() {
    if (counted || !window.fetch) return;
    counted = true;
    fetch(countUrl, { method: 'POST', headers: { 'X-Scan-Teller': '1' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d) showCount(d.count); })
      .catch(function () { /* teller is bijzaak */ });
  }
  var countUrl = (document.querySelector('script[src*="learning-agility.js"]') || {}).src
    ? new URL('../../tools/learning-agility/teller.php', document.querySelector('script[src*="learning-agility.js"]').src).href
    : 'teller.php';

  // Bewust niets bewaren: elk bezoek begint met een leeg formulier.
  function clearAll() {
    counted = false;
    form.reset();
    reflect.forEach(function (t) { t.value = ''; });
    form.querySelectorAll('.is-missing').forEach(function (x) { x.classList.remove('is-missing'); });
    result.hidden = true;
    updateStatus();
  }

  function updateStatus() {
    var a = answers();
    var n = count(a);
    status.textContent = n + ' van ' + TOTAL + ' beantwoord';
    status.classList.remove('is-error');
    form.querySelectorAll('.la-item').forEach(function (fs) {
      if (a[fs.getAttribute('data-q')]) fs.classList.remove('is-missing');
    });
    if (!result.hidden) {
      if (n === TOTAL) render(a); else result.hidden = true;
    }
  }

  function el(tag, cls, text) {
    var x = document.createElement(tag);
    if (cls) x.className = cls;
    if (text != null) x.textContent = text;
    return x;
  }

  function render(a) {
    dimsBox.textContent = '';
    scores(a).forEach(function (r) {
      var card = el('article', 'la-dim ' + r.level.cls);
      var head = el('div', 'la-dim-head');
      head.appendChild(el('h3', null, r.dim.name));
      var sc = el('p', 'la-score');
      sc.appendChild(el('b', null, String(r.score)));
      sc.appendChild(document.createTextNode(' / ' + r.max));
      head.appendChild(sc);
      card.appendChild(head);
      var bar = el('div', 'la-bar');
      var fill = el('span', 'la-fill');
      fill.style.width = Math.round((r.score - r.min) / (r.max - r.min) * 100) + '%';
      bar.appendChild(fill);
      card.appendChild(bar);
      card.appendChild(el('p', 'la-level mono-label', r.level.label + ' leerverandervermogen'));
      card.appendChild(el('p', 'la-dim-text', r.dim.text));
      card.appendChild(el('p', 'field-note', 'Vragen ' + r.dim.qs.map(function (q) { return REVERSE[q] ? q + ' (omgekeerd)' : q; }).join(', ')));
      dimsBox.appendChild(card);
    });
    document.getElementById('laWho').textContent = naam.value.trim() ? ' — ' + naam.value.trim() : '';
    result.hidden = false;
  }

  form.addEventListener('change', updateStatus);
  naam.addEventListener('input', function () { if (!result.hidden) render(answers()); });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var a = answers();
    if (count(a) < TOTAL) {
      var first = null;
      form.querySelectorAll('.la-item').forEach(function (fs) {
        var miss = !a[fs.getAttribute('data-q')];
        fs.classList.toggle('is-missing', miss);
        if (miss && !first) first = fs;
      });
      status.textContent = 'Nog ' + (TOTAL - count(a)) + ' vragen open. Ze zijn rood gemarkeerd.';
      status.classList.add('is-error');
      if (first) { first.scrollIntoView({ behavior: 'smooth', block: 'center' }); var i = first.querySelector('input'); if (i) i.focus({ preventScroll: true }); }
      return;
    }
    render(a);
    countOnce();
    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
    result.focus({ preventScroll: true });
  });

  document.getElementById('laReset').addEventListener('click', function () {
    if (!window.confirm('Alle antwoorden wissen?')) return;
    clearAll();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  document.getElementById('laPrint').addEventListener('click', function () { window.print(); });

  document.getElementById('laCopy').addEventListener('click', function () {
    var a = answers();
    if (count(a) < TOTAL) return;
    var lines = ['Learning Agility Scan' + (naam.value.trim() ? ' — ' + naam.value.trim() : '')];
    scores(a).forEach(function (r) { lines.push(r.dim.name + ': ' + r.score + '/' + r.max + ' (' + r.level.label.toLowerCase() + ')'); });
    var msg = document.getElementById('laCopyStatus');
    var text = lines.join('\n');
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { msg.textContent = 'Gekopieerd.'; }, function () { msg.textContent = text; });
    } else { msg.textContent = text; }
  });

  // Ook na terugknop of herladen (browsers vullen formulieren soms zelf terug).
  window.addEventListener('pageshow', clearAll);
  try { localStorage.removeItem(STORE); } catch (e) { /* oude opgeslagen antwoorden opruimen */ }
  clearAll();
})();
