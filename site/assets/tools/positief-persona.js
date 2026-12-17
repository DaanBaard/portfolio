/* Positief Persona Pedagogiek: formulier → pdf (jsPDF), volledig in de browser. */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };

  var form = $('ppForm'), drop = $('ppPhotoDrop'), input = $('ppPhoto');
  var hint = $('ppPhotoHint'), preview = $('ppPhotoPreview'), change = $('ppPhotoChange');
  var submitBtn = $('ppSubmit'), status = $('ppStatus');
  var done = $('ppDone'), filenameEl = $('ppFilename'), mailBtn = $('ppMail'), againBtn = $('ppAgain'), resetBtn = $('ppReset');
  if (!form) return;

  var PINK = [213, 34, 81];
  var DARK = [30, 30, 30];
  var photo = null;      // { dataUrl, width, height }
  var lastPdf = null;    // { blob, filename }

  function setStatus(text, isError) {
    status.textContent = text || '';
    status.classList.toggle('is-error', !!isError);
  }

  /* ------------------------------------------------------------ foto */

  function readPhoto(file) {
    return new Promise(function (resolve, reject) {
      if (!file || !/^image\//.test(file.type)) { reject(new Error('Kies een afbeelding, bijvoorbeeld een jpg of png.')); return; }
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        var max = 720;
        var scale = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight));
        var w = Math.max(1, Math.round(img.naturalWidth * scale));
        var h = Math.max(1, Math.round(img.naturalHeight * scale));
        var c = document.createElement('canvas');
        c.width = w; c.height = h;
        var ctx = c.getContext('2d');
        ctx.fillStyle = '#fff';            // transparante png's krijgen een witte achtergrond
        ctx.fillRect(0, 0, w, h);
        ctx.drawImage(img, 0, 0, w, h);
        URL.revokeObjectURL(url);
        resolve({ dataUrl: c.toDataURL('image/jpeg', 0.85), width: w, height: h });
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Deze foto kon niet gelezen worden. Probeer een jpg of png.')); };
      img.src = url;
    });
  }

  function usePhoto(file) {
    readPhoto(file).then(function (p) {
      photo = p;
      preview.src = p.dataUrl;
      preview.hidden = false;
      change.hidden = false;
      hint.hidden = true;
      drop.classList.remove('is-missing');
      setStatus('');
    }, function (err) { setStatus(err.message, true); });
  }

  input.addEventListener('change', function () { if (input.files && input.files[0]) usePhoto(input.files[0]); });
  ['dragenter', 'dragover'].forEach(function (t) {
    drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
  });
  ['dragleave', 'drop'].forEach(function (t) {
    drop.addEventListener(t, function () { drop.classList.remove('is-over'); });
  });
  drop.addEventListener('drop', function (e) {
    e.preventDefault();
    var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (f) usePhoto(f);
  });

  /* ------------------------------------------------------------ pdf */

  function clean(s) {
    return (s || '').normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-zA-Z0-9]/g, '');
  }

  function dateNL(iso) {
    var p = (iso || '').split('-');
    return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : iso;
  }

  // Kleine lijn-iconen in de linkerkolom van de pdf (foto, naam, datum).
  function iconPhoto(doc, x, y, s) {
    doc.roundedRect(x, y + s * 0.22, s, s * 0.66, 0.8, 0.8);
    doc.rect(x + s * 0.3, y + s * 0.08, s * 0.4, s * 0.14);
    doc.circle(x + s / 2, y + s * 0.55, s * 0.2);
  }
  function iconId(doc, x, y, s) {
    doc.roundedRect(x, y + s * 0.15, s, s * 0.7, 0.8, 0.8);
    doc.circle(x + s * 0.3, y + s * 0.42, s * 0.12);
    doc.line(x + s * 0.14, y + s * 0.72, x + s * 0.46, y + s * 0.72);
    doc.line(x + s * 0.56, y + s * 0.38, x + s * 0.86, y + s * 0.38);
    doc.line(x + s * 0.56, y + s * 0.55, x + s * 0.86, y + s * 0.55);
  }
  function iconCal(doc, x, y, s) {
    doc.roundedRect(x, y + s * 0.12, s, s * 0.8, 0.8, 0.8);
    doc.line(x, y + s * 0.34, x + s, y + s * 0.34);
    doc.line(x + s * 0.28, y, x + s * 0.28, y + s * 0.22);
    doc.line(x + s * 0.72, y, x + s * 0.72, y + s * 0.22);
    for (var r = 0; r < 2; r++) for (var c = 0; c < 3; c++) {
      doc.rect(x + s * (0.16 + c * 0.26), y + s * (0.46 + r * 0.22), s * 0.14, s * 0.12, 'F');
    }
  }

  function buildPdf(d) {
    var JsPDF = window.jspdf && window.jspdf.jsPDF;
    if (!JsPDF) throw new Error('jsPDF ontbreekt');
    var doc = new JsPDF({ unit: 'mm', format: 'a4' });
    var pageW = 210, pageH = 297, marginX = 20;
    doc.setProperties({ title: 'Positief Persona — ' + d.fullName, subject: 'Positief Persona Pedagogiek' });

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(26);
    doc.setTextColor(PINK[0], PINK[1], PINK[2]);
    doc.text('Positief Persona Pedagogiek', marginX, 28);

    var boxX = 108, boxW = 82, boxTop = 38, rowPhotoH = 42, rowNameH = 12, rowDateH = 12;
    var boxH = rowPhotoH + rowNameH + rowDateH;
    doc.setDrawColor(60, 60, 60);
    doc.setLineWidth(0.4);
    doc.rect(boxX, boxTop, boxW, boxH);
    doc.line(boxX, boxTop + rowPhotoH, boxX + boxW, boxTop + rowPhotoH);
    doc.line(boxX, boxTop + rowPhotoH + rowNameH, boxX + boxW, boxTop + rowPhotoH + rowNameH);

    // Foto passend in het vak, met 3 mm marge
    var pad = 3, availW = boxW - pad * 2, availH = rowPhotoH - pad * 2;
    var sc = Math.min(availW / d.photo.width, availH / d.photo.height);
    var pw = d.photo.width * sc, ph = d.photo.height * sc;
    doc.addImage(d.photo.dataUrl, 'JPEG', boxX + (boxW - pw) / 2, boxTop + (rowPhotoH - ph) / 2, pw, ph, undefined, 'FAST');

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(11);
    doc.setTextColor(DARK[0], DARK[1], DARK[2]);
    doc.text(d.fullName, boxX + 3, boxTop + rowPhotoH + rowNameH / 2 + 1.5);
    doc.text(d.birthDate, boxX + 3, boxTop + rowPhotoH + rowNameH + rowDateH / 2 + 1.5);

    var iconSize = 9, labelX = marginX + iconSize + 4;
    var rows = [
      [iconPhoto, 'Foto', boxTop + rowPhotoH / 2],
      [iconId, 'Voornaam + Achternaam', boxTop + rowPhotoH + rowNameH / 2],
      [iconCal, 'Geboortedatum', boxTop + rowPhotoH + rowNameH + rowDateH / 2]
    ];
    rows.forEach(function (r) {
      doc.setDrawColor(PINK[0], PINK[1], PINK[2]);
      doc.setFillColor(PINK[0], PINK[1], PINK[2]);
      doc.setLineWidth(0.5);
      r[0](doc, marginX, r[2] - iconSize / 2, iconSize);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(10.5);
      doc.setTextColor(DARK[0], DARK[1], DARK[2]);
      doc.text(r[1], labelX, r[2] + 1.2);
    });

    var y = boxTop + boxH + 14;
    var contentW = pageW - marginX * 2, bottom = pageH - 18, lineH = 5;
    d.sections.forEach(function (s) {
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(11);
      var lines = doc.splitTextToSize(s.text || '-', contentW);
      // Titel nooit los onderaan een pagina: minstens titel + 2 regels samen.
      if (y + 6 + Math.min(lines.length, 2) * lineH > bottom) { doc.addPage(); y = 24; }
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(13);
      doc.setTextColor(PINK[0], PINK[1], PINK[2]);
      doc.text(s.title, marginX, y);
      y += 6;
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(11);
      doc.setTextColor(DARK[0], DARK[1], DARK[2]);
      lines.forEach(function (line) {       // lange antwoorden lopen netjes door op de volgende pagina
        if (y > bottom) { doc.addPage(); y = 24; }
        doc.text(line, marginX, y);
        y += lineH;
      });
      y += 7;
    });
    return doc;
  }

  function download(blob, name) {
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
  }

  /* ------------------------------------------------------------ verzenden */

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    setStatus('');
    if (!photo) {
      drop.classList.add('is-missing');
      setStatus('Upload eerst een foto.', true);
      drop.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (!form.reportValidity()) return;

    var v = function (id) { return ($(id).value || '').trim(); };
    var voornaam = v('ppVoornaam'), achternaam = v('ppAchternaam');
    var data = {
      fullName: voornaam + ' ' + achternaam,
      birthDate: dateNL($('ppGeboortedatum').value),
      photo: photo,
      sections: Array.prototype.map.call(form.querySelectorAll('textarea[data-title]'), function (t) {
        return { title: t.getAttribute('data-title'), text: t.value.trim() };
      })
    };
    var filename = (clean(achternaam) + clean(voornaam) || 'PositiefPersona') + '.pdf';

    submitBtn.disabled = true;
    submitBtn.textContent = 'Bezig…';
    try {
      var blob = buildPdf(data).output('blob');
      lastPdf = { blob: blob, filename: filename };
      download(blob, filename);

      var subject = 'Positief Persona - ' + data.fullName;
      var body = 'Beste,\n\nHierbij mijn ingevulde Positief Persona-formulier, zie bijlage (' + filename + ').\n\nMet vriendelijke groet,\n' + data.fullName;
      mailBtn.href = 'mailto:?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
      filenameEl.textContent = filename;
      form.hidden = true;
      done.hidden = false;
      done.focus();
      done.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (err) {
      setStatus('Er ging iets mis bij het maken van de pdf. Probeer het nog eens.', true);
      if (window.console) console.error(err);
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Download pdf';
    }
  });

  againBtn.addEventListener('click', function () { if (lastPdf) download(lastPdf.blob, lastPdf.filename); });

  resetBtn.addEventListener('click', function () {
    form.reset();
    photo = null;
    lastPdf = null;
    preview.hidden = true;
    preview.removeAttribute('src');
    change.hidden = true;
    hint.hidden = false;
    done.hidden = true;
    form.hidden = false;
    setStatus('');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Waarschuw voordat je per ongeluk wegklikt met een half ingevuld formulier.
  window.addEventListener('beforeunload', function (e) {
    if (form.hidden) return;
    var filled = Array.prototype.some.call(form.querySelectorAll('input[type=text], textarea'), function (el) { return el.value.trim() !== ''; });
    if (filled || photo) { e.preventDefault(); e.returnValue = ''; }
  });
})();
