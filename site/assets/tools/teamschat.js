/* Teams groepschat generator: bouwt https://teams.microsoft.com/l/chat/0/0?users=…&topicName=… */
(function () {
  'use strict';
  var T = window.TeamsTools;
  var $ = function (id) { return document.getElementById(id); };

  var form = $('tcForm'), nameEl = $('tcName'), emailsEl = $('tcEmails');
  var countEl = $('tcCount'), invalidEl = $('tcInvalid'), invalidWrap = $('tcInvalidWrap');
  var dupEl = $('tcDup'), dupWrap = $('tcDupWrap');
  var linkEl = $('tcLink'), openBtn = $('tcOpen'), copyBtn = $('tcCopy'), clearBtn = $('tcClear'), status = $('tcStatus');
  if (!form || !T) return;

  var BASE = 'https://teams.microsoft.com/l/chat/0/0';

  function buildLink(name, emails) {
    var params = [];
    if (emails.length) params.push('users=' + emails.map(encodeURIComponent).join(','));
    if (name) params.push('topicName=' + encodeURIComponent(name));
    return params.length ? BASE + '?' + params.join('&') : BASE;
  }

  function update() {
    var parsed = T.parseEmails(emailsEl.value);
    var n = parsed.emails.length;
    countEl.textContent = n;
    invalidEl.textContent = parsed.invalid;
    invalidWrap.hidden = parsed.invalid === 0;
    dupEl.textContent = parsed.duplicates;
    dupWrap.hidden = parsed.duplicates === 0;

    var link = buildLink(nameEl.value.trim(), parsed.emails);
    linkEl.textContent = link;
    openBtn.disabled = copyBtn.disabled = n === 0;
    return n ? link : '';
  }

  function open() {
    var link = update();
    if (!link) { T.flash(status, 'Vul eerst minstens één geldig e-mailadres in.', true); emailsEl.focus(); return; }
    window.open(link, '_blank', 'noopener');
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); open(); });
  nameEl.addEventListener('input', update);
  emailsEl.addEventListener('input', update);
  copyBtn.addEventListener('click', function () {
    var link = update();
    if (!link) return;
    T.copyText(link).then(function () { T.flash(status, 'Gekopieerd.'); },
      function () { T.flash(status, 'Kopiëren lukte niet. Selecteer de link en kopieer hem zelf.', true); });
  });
  clearBtn.addEventListener('click', function () { nameEl.value = ''; emailsEl.value = ''; update(); nameEl.focus(); });
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') { e.preventDefault(); open(); }
  });

  update();
})();
