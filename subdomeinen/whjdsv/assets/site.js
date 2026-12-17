// Slider, mobiel menu en "terug naar boven"
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('[data-slider]').forEach(function (el) {
    var slides = el.querySelectorAll('.slide');
    var dots = el.querySelectorAll('[data-dot]');
    if (slides.length < 2) return;
    var i = 0, timer = null;
    function show(n) {
      slides[i].classList.remove('is-active');
      slides[i].setAttribute('aria-hidden', 'true');
      if (dots[i]) dots[i].removeAttribute('aria-current');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('is-active');
      slides[i].setAttribute('aria-hidden', 'false');
      if (dots[i]) dots[i].setAttribute('aria-current', 'true');
    }
    function start() { if (!reduce) { stop(); timer = setInterval(function () { show(i + 1); }, 5000); } }
    function stop() { if (timer) clearInterval(timer); timer = null; }
    el.querySelector('[data-prev]').addEventListener('click', function () { show(i - 1); start(); });
    el.querySelector('[data-next]').addEventListener('click', function () { show(i + 1); start(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.dataset.dot); start(); }); });
    el.addEventListener('mouseenter', stop);
    el.addEventListener('mouseleave', start);
    el.addEventListener('focusin', stop);
    start();
  });

  var nav = document.querySelector('.mainnav');
  var toggle = nav && nav.querySelector('.nav-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.querySelectorAll('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function () { nav.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); });
    });
  }

  var top = document.querySelector('.to-top');
  if (top) {
    var onScroll = function () { top.classList.toggle('show', window.scrollY > 400); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
})();
