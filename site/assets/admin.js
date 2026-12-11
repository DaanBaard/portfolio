// Beheer: ankeradres automatisch invullen vanuit de titel, zolang je het zelf niet aanpast.
(function () {
  'use strict';
  var src = document.querySelector('[data-slug-source]');
  var dst = document.querySelector('[data-slug-target]');
  if (!src || !dst) return;
  var touched = dst.value !== '';
  dst.addEventListener('input', function () { touched = true; });
  src.addEventListener('input', function () {
    if (touched) return;
    dst.value = src.value.toLowerCase()
      .normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  });
})();
