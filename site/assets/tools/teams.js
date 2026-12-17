/* Gedeelde hulpjes voor de Teams-tools. Alles draait lokaal in de browser. */
(function () {
  'use strict';

  var EMAIL = /[A-Z0-9._%+'-]+@[A-Z0-9.-]+\.[A-Z]{2,}/ig;

  /** Haalt alle e-mailadressen uit vrije tekst ("Naam <a@b.nl>; c@d.nl"), in kleine letters. */
  function parseEmails(text) {
    var found = (text || '').match(EMAIL) || [];
    var seen = Object.create(null);
    var unique = [];
    var dup = 0;
    found.forEach(function (raw) {
      var mail = raw.toLowerCase().replace(/^[.'-]+|[.'-]+$/g, '');
      if (seen[mail]) { dup++; return; }
      seen[mail] = true;
      unique.push(mail);
    });
    // Stukjes met een @ die geen geldig adres opleveren (bijv. "jan@school" of "@klas").
    var pieces = (text || '').split(/[\s,;<>()"]+/).filter(function (p) { return p.indexOf('@') !== -1; });
    var invalid = pieces.filter(function (p) { EMAIL.lastIndex = 0; return !EMAIL.test(p); }).length;
    EMAIL.lastIndex = 0;
    return { emails: unique, duplicates: dup, invalid: invalid };
  }

  /** Kopieert tekst; valt terug op selecteren + execCommand voor oudere browsers. */
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(ta);
      if (ok) { resolve(); } else { reject(new Error('copy')); }
    });
  }

  /** Korte melding die na een paar seconden weer verdwijnt. */
  function flash(el, text, isError) {
    if (!el) return;
    el.textContent = text;
    el.classList.toggle('is-error', !!isError);
    clearTimeout(el._t);
    el._t = setTimeout(function () { el.textContent = ''; el.classList.remove('is-error'); }, 3500);
  }

  window.TeamsTools = { parseEmails: parseEmails, copyText: copyText, flash: flash };
})();
