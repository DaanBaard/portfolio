// Artikel-editor (Quill 2, lokaal meegeleverd).
// - Plakken uit Word / Google Docs: Quill zet de opmaak om; alleen toegestane opmaak blijft over.
// - Afbeeldingen: knop, plakken of slepen → direct geüpload naar /uploads.
// - Bij opslaan gaat nette HTML naar de server, die alles nog een keer opschoont.
(function () {
  'use strict';
  var form = document.querySelector('[data-editor-form]');
  var holder = document.getElementById('editor');
  var field = document.getElementById('body-field');
  var status = document.querySelector('.editor-status');
  if (!form || !holder || !field || !window.Quill) return; // zonder JS werkt het tekstvak als noodoplossing

  field.hidden = true;
  holder.hidden = false;
  form.classList.add('has-editor');

  var uploadUrl = holder.getAttribute('data-upload-url');
  var csrf = holder.getAttribute('data-csrf');
  var defaultHint = status ? status.textContent : '';
  var pending = 0;

  function say(msg, isError) {
    if (!status) return;
    status.textContent = msg || defaultHint;
    status.classList.toggle('is-error', !!isError);
  }

  var quill = new window.Quill(holder, {
    theme: 'snow',
    placeholder: 'Begin hier met schrijven, of plak je tekst uit Word of Google Docs…',
    formats: ['header', 'bold', 'italic', 'underline', 'strike', 'link', 'list', 'blockquote', 'code-block', 'image'],
    modules: {
      toolbar: { container: '#toolbar', handlers: { image: pickImage } },
      uploader: {
        mimetypes: ['image/png', 'image/jpeg', 'image/gif', 'image/webp'],
        handler: function (range, files) {
          files.forEach(function (f, i) { upload(f, range.index + i); });
        }
      },
      history: { delay: 1000, maxStack: 200, userOnly: true }
    }
  });

  // Scripts en stijlblokken uit geplakte HTML (bijv. uit Word) niet als tekst overnemen.
  var Delta = window.Quill.import('delta');
  ['SCRIPT', 'STYLE', 'TITLE', 'META'].forEach(function (tag) {
    quill.clipboard.addMatcher(tag, function () { return new Delta(); });
  });

  var initial = document.getElementById('editor-initial');
  if (initial && initial.innerHTML.trim() !== '') {
    quill.setContents(quill.clipboard.convert({ html: initial.innerHTML }), 'silent');
  }
  quill.history.clear();

  /* ------------------------------------------------------------ afbeeldingen */
  function pickImage() {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/png,image/jpeg,image/gif,image/webp';
    input.addEventListener('change', function () {
      if (input.files && input.files[0]) {
        var range = quill.getSelection(true);
        upload(input.files[0], range ? range.index : quill.getLength());
      }
    });
    input.click();
  }

  function upload(file, index) {
    if (file.size > 5 * 1024 * 1024) {
      say('"' + file.name + '" is groter dan 5 MB. Verklein hem eerst.', true);
      return;
    }
    pending++;
    say('Afbeelding uploaden…');
    var data = new FormData();
    data.append('csrf', csrf);
    data.append('image', file);
    fetch(uploadUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { error: 'Onverwacht antwoord van de server.' }; }); })
      .then(function (res) {
        if (!res || !res.url) throw new Error((res && res.error) || 'Uploaden mislukt.');
        quill.insertEmbed(index, 'image', res.url, 'user');
        quill.setSelection(index + 1, 0, 'silent');
        say('Afbeelding toegevoegd.');
      })
      .catch(function (err) { say(err.message, true); })
      .then(function () { pending--; });
  }

  /* --------------------------- waarschuwen voor afbeeldingen op andere servers */
  function checkRemoteImages() {
    var remote = Array.prototype.filter.call(holder.querySelectorAll('.ql-editor img'), function (img) {
      return /^https?:\/\//i.test(img.getAttribute('src') || '') && img.src.indexOf(location.origin + '/') !== 0;
    });
    if (remote.length) {
      say('Let op: ' + remote.length + ' afbeelding' + (remote.length === 1 ? ' staat' : 'en staan') +
        ' nog op een andere server (bijvoorbeeld Google). Zulke links verlopen vaak. Sla het plaatje op je computer op en sleep het opnieuw in de tekst.', true);
    }
  }

  /* -------------------------------------------- niet per ongeluk werk kwijtraken */
  var dirty = false;
  quill.on('text-change', function (delta, old, source) {
    if (source === 'user') dirty = true;
    window.clearTimeout(checkRemoteImages.t);
    checkRemoteImages.t = window.setTimeout(checkRemoteImages, 400);
  });
  form.addEventListener('input', function () { dirty = true; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  /* ---------------------------------------------------------------- opslaan */
  form.addEventListener('submit', function (e) {
    if (pending > 0) {
      e.preventDefault();
      say('Wacht even tot de afbeelding klaar is met uploaden.', true);
      return;
    }
    var empty = quill.getText().trim() === '' && !holder.querySelector('.ql-editor img');
    field.value = empty ? '' : quill.getSemanticHTML();
    dirty = false;
  });

  // Ctrl/Cmd+S = opslaan
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
      e.preventDefault();
      if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
    }
  });
})();
