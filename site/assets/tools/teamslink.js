/* Teamslink: bouwt https://teams.microsoft.com/l/meeting/new?subject=…&startTime=…&endTime=…&attendees=…&content=… */
(function () {
  'use strict';
  var T = window.TeamsTools;
  var $ = function (id) { return document.getElementById(id); };

  var form = $('tlForm'), subjectEl = $('tlSubject'), startEl = $('tlStart'), endEl = $('tlEnd');
  var attEl = $('tlAttendees'), contentEl = $('tlContent'), note = $('tlTimeNote');
  var countEl = $('tlCount'), invalidEl = $('tlInvalid'), invalidWrap = $('tlInvalidWrap');
  var linkEl = $('tlLink'), copyBtn = $('tlCopy'), clearBtn = $('tlClear'), status = $('tlStatus');
  if (!form || !T) return;

  var BASE = 'https://teams.microsoft.com/l/meeting/new';
  var pad = function (n) { return String(n).padStart(2, '0'); };

  /** "2026-12-17T10:00" (lokale tijd) → "2026-12-17T10:00:00+01:00" */
  function toIsoWithOffset(value) {
    if (!value) return '';
    var dt = new Date(value);
    if (isNaN(dt)) return '';
    var tz = -dt.getTimezoneOffset();
    var sign = tz >= 0 ? '+' : '-';
    return dt.getFullYear() + '-' + pad(dt.getMonth() + 1) + '-' + pad(dt.getDate()) +
      'T' + pad(dt.getHours()) + ':' + pad(dt.getMinutes()) + ':00' +
      sign + pad(Math.floor(Math.abs(tz) / 60)) + ':' + pad(Math.abs(tz) % 60);
  }

  function toLocalInput(dt) {
    return dt.getFullYear() + '-' + pad(dt.getMonth() + 1) + '-' + pad(dt.getDate()) + 'T' + pad(dt.getHours()) + ':' + pad(dt.getMinutes());
  }

  function q(key, val) { return key + '=' + encodeURIComponent(val); }

  function update() {
    var parsed = T.parseEmails(attEl.value);
    countEl.textContent = parsed.emails.length;
    invalidEl.textContent = parsed.invalid;
    invalidWrap.hidden = parsed.invalid === 0;

    var start = toIsoWithOffset(startEl.value);
    var end = toIsoWithOffset(endEl.value);
    var wrongOrder = start && end && new Date(endEl.value) <= new Date(startEl.value);
    note.hidden = !wrongOrder;
    note.textContent = wrongOrder ? 'Het einde ligt vóór de start. Teams zal dat corrigeren of weigeren.' : '';
    note.classList.toggle('is-error', !!wrongOrder);

    var params = [];
    var subject = subjectEl.value.trim();
    var content = contentEl.value.trim();
    if (subject) params.push(q('subject', subject));
    if (start) params.push(q('startTime', start));
    if (end) params.push(q('endTime', end));
    if (parsed.emails.length) params.push('attendees=' + parsed.emails.map(encodeURIComponent).join(','));
    if (content) params.push(q('content', content));

    var link = params.length ? BASE + '?' + params.join('&') : BASE;
    linkEl.textContent = link;
    return link;
  }

  // Start gekozen en nog geen einde? Zet het einde alvast een uur later.
  startEl.addEventListener('change', function () {
    if (startEl.value && !endEl.value) {
      var dt = new Date(startEl.value);
      if (!isNaN(dt)) { dt.setHours(dt.getHours() + 1); endEl.value = toLocalInput(dt); }
    }
    update();
  });

  [subjectEl, startEl, endEl, attEl, contentEl].forEach(function (el) { el.addEventListener('input', update); });

  form.addEventListener('submit', function (e) { e.preventDefault(); window.open(update(), '_blank', 'noopener'); });
  copyBtn.addEventListener('click', function () {
    T.copyText(update()).then(function () { T.flash(status, 'Gekopieerd.'); },
      function () { T.flash(status, 'Kopiëren lukte niet. Selecteer de link en kopieer hem zelf.', true); });
  });
  clearBtn.addEventListener('click', function () {
    [subjectEl, startEl, endEl, attEl, contentEl].forEach(function (el) { el.value = ''; });
    update();
    subjectEl.focus();
  });

  update();
})();
