// Beheer whjdsv.nl: één pagina, alle inhoud wordt in één keer opgeslagen via api/save.php
(function () {
  'use strict';
  var cfg = window.WHJDSV;
  var data = cfg.content;
  var dirty = false;
  var app = document.getElementById('app');
  var saveBtn = document.getElementById('save');
  var statusEl = document.getElementById('status');

  // ---------- hulpjes ----------
  function h(tag, attrs, kids) {
    var el = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) return;
      if (k === 'class') el.className = v;
      else if (k === 'text') el.textContent = v;
      else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
      else el.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }
  function uid() { var a = new Uint8Array(6); crypto.getRandomValues(a); return Array.from(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join(''); }
  function markDirty() {
    dirty = true; saveBtn.disabled = false;
    statusEl.textContent = 'Niet-opgeslagen wijzigingen'; statusEl.className = 'warn';
  }
  function setStatus(t, cls) { statusEl.textContent = t; statusEl.className = cls || ''; }
  function api(url, opts) {
    opts = opts || {};
    opts.headers = Object.assign({ 'X-CSRF-Token': cfg.csrf }, opts.headers || {});
    opts.credentials = 'same-origin';
    return fetch(url, opts).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Onverwacht antwoord van de server (' + r.status + ')' }; });
    });
  }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  // ---------- velden ----------
  function field(obj, key, label, type, help) {
    var input;
    if (type === 'textarea') {
      input = h('textarea', { rows: 4 });
    } else if (type === 'rating') {
      input = h('select', {}, [0, 1, 2, 3, 4, 5].map(function (n) { return h('option', { value: n, text: n === 0 ? 'Geen sterren tonen' : n + ' van 5' }); }));
    } else {
      input = h('input', { type: type === 'url' ? 'url' : type === 'email' ? 'email' : 'text' });
    }
    input.value = obj[key] == null ? '' : obj[key];
    input.addEventListener('input', function () {
      obj[key] = type === 'rating' ? parseInt(input.value, 10) : input.value;
      markDirty();
    });
    input.addEventListener('change', function () {
      if (type === 'url' && input.value && !/^(https?:\/\/|mailto:|#|\/)/i.test(input.value)) {
        input.value = 'https://' + input.value; obj[key] = input.value; markDirty();
      }
    });
    return h('label', { class: 'field' }, [h('span', { text: label }), input, help ? h('small', { text: help }) : null]);
  }

  function imgSrc(v) { return v || ''; }

  // Tekenteller onder een tekstveld
  function counted(wrap, max) {
    var input = wrap.querySelector('textarea,input');
    var out = h('small', { class: 'counter' });
    function upd() { var n = input.value.length; out.textContent = n + ' tekens' + (n > max ? ' (te lang, Google kort hem af)' : n < 70 ? ' (wat kort)' : ''); out.className = 'counter' + (n > max ? ' warn' : ''); }
    input.addEventListener('input', upd); upd();
    wrap.appendChild(out);
    return wrap;
  }

  function imageField(obj, key, label) {
    var preview = h('img', { alt: '', class: 'preview' });
    var empty = h('div', { class: 'preview empty', text: 'Geen afbeelding' });
    var urlInput = h('input', { type: 'text', placeholder: 'uploads/... of https://...' });
    var file = h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif,image/avif', class: 'visually-hidden' });
    var info = h('small');
    function refresh() {
      var v = obj[key] || '';
      urlInput.value = v;
      preview.src = imgSrc(v); preview.hidden = !v; empty.hidden = !!v;
      var isOld = v.indexOf('//' + cfg.oldHost + '/') > -1 || v.indexOf('//www.' + cfg.oldHost + '/') > -1;
      info.textContent = isOld ? 'Staat nog op de oude WordPress-site. Kopieer hem via Back-up → "Afbeeldingen overnemen".' : '';
      info.className = isOld ? 'note-old' : '';
    }
    urlInput.addEventListener('change', function () { obj[key] = urlInput.value.trim(); refresh(); markDirty(); });
    var btn = h('button', { type: 'button', class: 'btn', text: 'Uploaden…', onclick: function () { file.click(); } });
    file.addEventListener('change', function () {
      var f = file.files[0]; if (!f) return;
      btn.disabled = true; btn.textContent = 'Bezig…';
      prepareImage(f).then(function (blob) {
        var fd = new FormData(); fd.append('file', blob, f.name);
        return api('api/upload.php', { method: 'POST', body: fd });
      }).then(function (res) {
        if (!res.ok) throw new Error(res.error || 'Upload mislukt');
        obj[key] = res.path; refresh(); markDirty();
        setStatus('Afbeelding geüpload. Vergeet niet op Opslaan te klikken.', 'warn');
      }).catch(function (err) { alert(err.message); })
        .then(function () { btn.disabled = false; btn.textContent = 'Uploaden…'; file.value = ''; });
    });
    var clear = h('button', { type: 'button', class: 'linkbtn', text: 'Weghalen', onclick: function () { obj[key] = ''; refresh(); markDirty(); } });
    refresh();
    return h('div', { class: 'field imgfield' }, [
      h('span', { text: label }),
      h('div', { class: 'imgrow' }, [preview, empty, h('div', { class: 'imgctl' }, [h('div', { class: 'btnrow' }, [btn, clear, file]), urlInput, info])])
    ]);
  }

  // Grote foto's in de browser verkleinen (max 1400px) voordat ze geüpload worden.
  function prepareImage(f) {
    var MAX = 1400;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size < 350 * 1024) return Promise.resolve(f);
    return new Promise(function (resolve) {
      var url = URL.createObjectURL(f), img = new Image();
      img.onload = function () {
        var s = Math.min(1, MAX / Math.max(img.width, img.height));
        var c = document.createElement('canvas');
        c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { resolve(b && b.size < f.size ? b : f); }, 'image/webp', 0.85);
      };
      img.onerror = function () { URL.revokeObjectURL(url); resolve(f); };
      img.src = url;
    });
  }

  function card(title, kids, intro) {
    return h('section', { class: 'card' }, [h('h2', { text: title }), intro ? h('p', { class: 'intro', text: intro }) : null].concat(kids));
  }

  // Lijst met items (slider, shirts): volgorde, verwijderen, toevoegen
  function list(arr, opts) {
    var wrap = h('div', { class: 'list' });
    function draw() {
      wrap.textContent = '';
      arr.forEach(function (item, i) {
        var head = h('div', { class: 'item-head' }, [
          item.img ? h('img', { class: 'thumb', src: item.img, alt: '' }) : h('span', { class: 'thumb' }),
          h('strong', { text: (i + 1) + '. ' + (opts.title(item) || '(zonder titel)') }),
          opts.toggle ? h('label', { class: 'check' }, [
            (function () { var cb = h('input', { type: 'checkbox' }); cb.checked = item.visible !== false; cb.addEventListener('change', function () { item.visible = cb.checked; markDirty(); draw(); }); return cb; })(),
            ' Zichtbaar'
          ]) : null,
          h('span', { class: 'item-actions' }, [
            h('button', { type: 'button', class: 'icon-btn', title: 'Omhoog', 'aria-label': 'Omhoog', text: '▲', disabled: i === 0, onclick: function () { arr.splice(i - 1, 0, arr.splice(i, 1)[0]); markDirty(); draw(); } }),
            h('button', { type: 'button', class: 'icon-btn', title: 'Omlaag', 'aria-label': 'Omlaag', text: '▼', disabled: i === arr.length - 1, onclick: function () { arr.splice(i + 1, 0, arr.splice(i, 1)[0]); markDirty(); draw(); } }),
            h('button', { type: 'button', class: 'icon-btn danger', text: 'Verwijderen', onclick: function () {
              if (confirm('“' + (opts.title(item) || 'Dit item') + '” verwijderen?')) { arr.splice(i, 1); markDirty(); draw(); }
            } })
          ])
        ]);
        var body = h('div', { class: 'item-body' }, opts.fields(item));
        var det = h('details', { class: 'item' + (item.visible === false ? ' is-hidden' : '') }, [h('summary', {}, [head]), body]);
        if (item.__open) { det.open = true; delete item.__open; }
        wrap.appendChild(det);
      });
    }
    draw();
    var add = h('button', { type: 'button', class: 'btn', text: opts.addLabel, onclick: function () {
      var n = opts.create(); n.__open = true; arr.push(n); markDirty(); draw();
    } });
    return h('div', {}, [wrap, add]);
  }

  // ---------- onderdelen ----------
  var sections = {
    algemeen: { label: 'Algemeen', render: function () {
      var s = data.site;
      return [card('Algemeen', [
        field(s, 'title', 'Naam van de site', 'text', 'Staat linksboven op de pagina.'),
        h('div', { class: 'grid3' }, [field(s, 'tagline1', 'Bovenbalk 1'), field(s, 'tagline2', 'Bovenbalk 2'), field(s, 'tagline3', 'Bovenbalk 3')]),
        field(s, 'shop_url', 'Link naar de shop', 'url', 'Gebruikt voor “Shop” in het menu.'),
        field(s, 'instagram', 'Instagram', 'url'),
        h('div', { class: 'grid2' }, [field(s, 'email', 'E-mailadres', 'email'), field(s, 'website', 'Website', 'url')])
      ]), card('Vindbaar in Google', [
        field(s, 'seo_title', 'Titel in Google', 'text', 'Leeg laten = “Onderwijs kleding en cadeaus voor juf en meester | whjdsv”. Houd hem onder de 60 tekens en gebruik je zoektermen: onderwijs kleding, cadeau, juf, meester.'),
        counted(field(s, 'description', 'Omschrijving in Google', 'textarea', 'De tekst onder de titel in de zoekresultaten. Ideaal: 120 tot 160 tekens.'), 160),
        field(s, 'canonical', 'Vaste adres van de site', 'url', 'Vul https://whjdsv.nl/ in zodra whjdsv.nl bij Mijndomein aan deze site gekoppeld is (niet eerder). Andere adressen, zoals het subdomein, sturen bezoekers en Google dan permanent door naar dit adres. Leeg laten = het adres waarop de site nu draait.'),
        imageField(s, 'share_image', 'Afbeelding bij het delen (optioneel)'),
        field(s, 'google_verification', 'Google Search Console-code (optioneel)', 'text', 'Kies in Search Console “HTML-tag” en plak de code of de hele regel hier.')
      ], 'Deze instellingen bepalen hoe de site in Google en bij het delen op WhatsApp, Facebook en LinkedIn verschijnt.')];
    } },
    bovenaan: { label: 'Bovenaan', render: function () {
      var x = data.hero;
      return [card('Bovenaan de pagina', [
        field(x, 'heading', 'Kop'),
        field(x, 'text', 'Tekst', 'textarea', 'Een lege regel ertussen maakt een nieuwe alinea.'),
        h('div', { class: 'grid2' }, [field(x, 'button_text', 'Tekst op de knop'), field(x, 'button_link', 'Link van de knop', 'url')])
      ]), card('Foto’s rechtsboven (wisselen automatisch)', [list(data.slides, {
        title: function (i) { return i.caption || i.alt; },
        addLabel: '+ Foto toevoegen',
        create: function () { return { id: uid(), img: '', alt: '', caption: '', link: data.site.shop_url || '' }; },
        fields: function (i) { return [imageField(i, 'img', 'Afbeelding'), field(i, 'alt', 'Beschrijving van de foto', 'text', 'Voor slechtzienden en Google: wat staat er op de foto?'), field(i, 'caption', 'Onderschrift (optioneel)'), field(i, 'link', 'Link bij klikken (optioneel)', 'url')]; }
      })])];
    } },
    shirts: { label: 'Shirts', render: function () {
      return [card('Kop boven de shirts', [field(data.shirts_section, 'heading', 'Kop'), field(data.shirts_section, 'text', 'Tekst', 'textarea')]),
        card('Shirts', [list(data.shirts, {
          toggle: true,
          title: function (i) { return i.title; },
          addLabel: '+ Shirt toevoegen',
          create: function () { return { id: uid(), img: '', alt: '', title: '', subtitle: '', colors: 'Verkrijgbaar in verschillende kleuren', rating: 4, link: data.site.shop_url || '', visible: true }; },
          fields: function (i) { return [
            imageField(i, 'img', 'Foto'),
            field(i, 'alt', 'Beschrijving van de foto', 'text', 'Bijvoorbeeld: Een zwart shirt met de tekst “Heeft u de cijfers al?”'),
            h('div', { class: 'grid2' }, [field(i, 'title', 'Titel'), field(i, 'subtitle', 'Ondertitel')]),
            h('div', { class: 'grid2' }, [field(i, 'colors', 'Regel over kleuren'), field(i, 'rating', 'Sterren', 'rating')]),
            field(i, 'link', 'Link naar dit shirt in de shop', 'url')
          ]; }
        })], 'Alleen zichtbare shirts met een foto komen op de site. Open een shirt om het te bewerken.')];
    } },
    cadeaus: { label: 'Cadeaus', render: function () {
      var g = data.gifts;
      return [card('Blok “Cadeau voor juf, meester of collega”', [
        field(g, 'heading', 'Kop'),
        field(g, 'text', 'Tekst', 'textarea', 'Noem hier de woorden waarop mensen zoeken, zoals kerstcadeau, eindejaarscadeau of relatiegeschenk.'),
        h('div', { class: 'grid2' }, [field(g, 'button_text', 'Tekst op de knop'), field(g, 'button_link', 'Link van de knop', 'url')])
      ]), card('Cadeau-ideeën', [list(data.gift_ideas, {
        title: function (i) { return i.title; },
        addLabel: '+ Idee toevoegen',
        create: function () { return { id: uid(), title: '', text: '' }; },
        fields: function (i) { return [field(i, 'title', 'Titel'), field(i, 'text', 'Tekst', 'textarea')]; }
      })], 'Laat je alle ideeën weg en de kop leeg, dan verdwijnt het blok van de site.')];
    } },
    vragen: { label: 'Vragen', render: function () {
      return [card('Veelgestelde vragen', [list(data.faq, {
        title: function (i) { return i.question; },
        addLabel: '+ Vraag toevoegen',
        create: function () { return { id: uid(), question: '', answer: '' }; },
        fields: function (i) { return [field(i, 'question', 'Vraag'), field(i, 'answer', 'Antwoord', 'textarea')]; }
      })], 'Staan onderaan de pagina en gaan ook als vraag en antwoord naar Google.')];
    } },
    over: { label: 'Over', render: function () {
      var a = data.about;
      return [card('Over', [
        h('div', { class: 'grid2' }, [field(a, 'label', 'Klein kopje (roze)'), field(a, 'heading', 'Kop')]),
        field(a, 'text', 'Tekst', 'textarea'),
        h('div', { class: 'grid2' }, [
          h('div', {}, [field(a, 'block1_title', 'Blok 1: titel'), field(a, 'block1_text', 'Blok 1: tekst', 'textarea')]),
          h('div', {}, [field(a, 'block2_title', 'Blok 2: titel'), field(a, 'block2_text', 'Blok 2: tekst', 'textarea')])
        ])
      ]), card('Drie foto’s naast de tekst', a.images.map(function (im, n) {
        return h('div', { class: 'subcard' }, [imageField(im, 'img', 'Foto ' + (n + 1)), h('div', { class: 'grid2' }, [field(im, 'alt', 'Beschrijving'), field(im, 'link', 'Link (optioneel)', 'url')])]);
      }))];
    } },
    footer: { label: 'Onderaan', render: function () {
      var f = data.footer;
      return [card('Onderaan de pagina', [
        field(f, 'heading', 'Kop links'), field(f, 'text', 'Tekst links', 'textarea'), field(f, 'contact_heading', 'Kop rechts (boven e-mail en website)'),
        h('p', { class: 'intro', text: 'E-mail, website en social media pas je aan bij Algemeen.' })
      ])];
    } },
    backup: { label: 'Back-up', render: function () {
      var out = h('p', { class: 'intro' });
      var importFile = h('input', { type: 'file', accept: 'application/json,.json', class: 'visually-hidden' });
      importFile.addEventListener('change', function () {
        var f = importFile.files[0]; if (!f) return;
        if (!confirm('Alle huidige inhoud vervangen door deze back-up?')) { importFile.value = ''; return; }
        var fd = new FormData(); fd.append('file', f);
        api('api/import.php', { method: 'POST', body: fd }).then(function (r) {
          if (!r.ok) throw new Error(r.error);
          data = r.content; dirty = false; saveBtn.disabled = true; setStatus('Back-up teruggezet.', 'ok'); show('backup');
        }).catch(function (e) { alert(e.message); }).then(function () { importFile.value = ''; });
      });
      var oldCount = countOld();
      var copyBtn = h('button', { type: 'button', class: 'btn btn-primary', text: 'Afbeeldingen overnemen (' + oldCount + ')', disabled: oldCount === 0, onclick: function () {
        if (dirty) { alert('Sla eerst je wijzigingen op.'); return; }
        copyBtn.disabled = true; copyBtn.textContent = 'Bezig met kopiëren…';
        api('api/import_old_images.php', { method: 'POST' }).then(function (r) {
          if (!r.ok) throw new Error(r.error);
          data = r.content;
          out.textContent = r.copied + ' afbeelding(en) gekopieerd.' + (r.failed.length ? ' Niet gelukt: ' + r.failed.join(', ') : '');
          setStatus('Afbeeldingen overgenomen en opgeslagen.', 'ok');
          copyBtn.textContent = 'Afbeeldingen overnemen (' + countOld() + ')';
          copyBtn.disabled = countOld() === 0;
        }).catch(function (e) { alert(e.message); copyBtn.disabled = false; copyBtn.textContent = 'Afbeeldingen overnemen'; });
      } });
      return [
        card('Back-up', [
          h('p', { class: 'intro', text: 'Download af en toe een back-up, en altijd voordat je een nieuwe versie van de site uploadt. Foto’s zitten niet in de back-up; die staan in de map uploads/.' }),
          h('div', { class: 'btnrow' }, [
            h('a', { class: 'btn btn-primary', href: 'api/export.php', text: 'Back-up downloaden' }),
            h('button', { type: 'button', class: 'btn', text: 'Back-up terugzetten…', onclick: function () { importFile.click(); } }),
            importFile
          ])
        ]),
        card('Afbeeldingen van de oude site', [
          h('p', { class: 'intro', text: 'Bij de overstap verwijzen de foto’s nog naar de oude WordPress-site (' + cfg.oldHost + '). Kopieer ze hier naar deze site vóórdat je WordPress weghaalt.' }),
          copyBtn, out
        ])
      ];
    } },
    wachtwoord: { label: 'Wachtwoord', render: function () {
      var obj = { current: '', new: '', repeat: '' };
      var msg = h('p', { class: 'intro' });
      function pw(key, label, ac) {
        var i = h('input', { type: 'password', autocomplete: ac });
        i.addEventListener('input', function () { obj[key] = i.value; });
        return h('label', { class: 'field' }, [h('span', { text: label }), i]);
      }
      var btn = h('button', { type: 'button', class: 'btn btn-primary', text: 'Wachtwoord wijzigen', onclick: function () {
        btn.disabled = true;
        api('api/password.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(obj) })
          .then(function (r) {
            if (!r.ok) throw new Error(r.error || 'Wijzigen mislukt');
            msg.textContent = 'Je wachtwoord is gewijzigd.'; msg.className = 'intro ok';
            app.querySelectorAll('input[type=password]').forEach(function (i) { i.value = ''; });
            obj.current = obj.new = obj.repeat = '';
          })
          .catch(function (e) { msg.textContent = e.message; msg.className = 'intro err'; })
          .then(function () { btn.disabled = false; });
      } });
      return [card('Wachtwoord wijzigen', [
        pw('current', 'Huidig wachtwoord', 'current-password'),
        h('div', { class: 'grid2' }, [pw('new', 'Nieuw wachtwoord (minstens 10 tekens)', 'new-password'), pw('repeat', 'Nieuw wachtwoord, nog een keer', 'new-password')]),
        btn, msg,
        h('p', { class: 'intro', text: 'Wachtwoord vergeten? Verwijder via FTP het bestand data/wachtwoord.php en open admin.php: dan kun je een nieuw wachtwoord instellen.' })
      ])];
    } }
  };

  function countOld() {
    var n = 0, re = new RegExp('^https://(www\\.)?' + cfg.oldHost.replace(/\./g, '\\.') + '/');
    data.slides.concat(data.shirts, data.about.images).forEach(function (x) { if (re.test(x.img || '')) n++; });
    return n;
  }

  // ---------- tabs ----------
  var tabs = document.getElementById('tabs');
  var current = (location.hash || '#algemeen').slice(1);
  if (!sections[current]) current = 'algemeen';
  Object.keys(sections).forEach(function (k) {
    tabs.appendChild(h('a', { href: '#' + k, 'data-tab': k, text: sections[k].label }));
  });
  function show(k) {
    current = k;
    tabs.querySelectorAll('a').forEach(function (a) { a.classList.toggle('active', a.dataset.tab === k); if (a.dataset.tab === k) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    app.textContent = '';
    sections[k].render().forEach(function (el) { app.appendChild(el); });
  }
  window.addEventListener('hashchange', function () { var k = location.hash.slice(1); if (sections[k]) show(k); });

  // ---------- opslaan ----------
  function save() {
    saveBtn.disabled = true; setStatus('Opslaan…');
    var payload = JSON.parse(JSON.stringify(data, function (k, v) { return k === '__open' ? undefined : v; }));
    api('api/save.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
      .then(function (r) {
        if (!r.ok) throw new Error(r.error || 'Opslaan mislukt');
        data = r.content; dirty = false;
        setStatus('Opgeslagen om ' + new Date().toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }) + '.', 'ok');
        show(current);
      })
      .catch(function (e) { saveBtn.disabled = false; setStatus(e.message, 'err'); });
  }
  saveBtn.addEventListener('click', save);
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); if (dirty) save(); }
  });

  show(current);
})();
