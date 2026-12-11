// @ts-nocheck

// ===== Slide banner =====
(function () {
  var slides = [].slice.call(document.querySelectorAll('.slide'));
  var dots = [].slice.call(document.querySelectorAll('.dots i'));
  if (!slides.length) return;
  var i = 0, timer;

  function show(n) {
    i = (n + slides.length) % slides.length;
    slides.forEach(function (s, k) { s.classList.toggle('on', k === i); });
    dots.forEach(function (d, k) { d.classList.toggle('on', k === i); });
  }
  function play() {
    clearInterval(timer);
    if (slides.length > 1) timer = setInterval(function () { show(i + 1); }, 5500);
  }

  var prev = document.getElementById('prev');
  var next = document.getElementById('next');
  if (prev) prev.onclick = function () { show(i - 1); play(); };
  if (next) next.onclick = function () { show(i + 1); play(); };
  dots.forEach(function (d, k) { d.onclick = function () { show(k); play(); }; });

  var hero = document.querySelector('.hero'), x0 = null;
  if (hero) {
    hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); play(); }
      x0 = null;
    });
  }

  show(0);
  play();
})();

// ===== Ulasan berganti otomatis =====
(function () {
  var cards = [].slice.call(document.querySelectorAll('.rcard'));
  var dots = [].slice.call(document.querySelectorAll('.rdots i'));
  if (!cards.length) return;
  var r = 0, timer;

  function show(n) {
    r = (n + cards.length) % cards.length;
    cards.forEach(function (c, k) { c.classList.toggle('on', k === r); });
    dots.forEach(function (d, k) { d.classList.toggle('on', k === r); });
  }
  function play() {
    clearInterval(timer);
    if (cards.length > 1) timer = setInterval(function () { show(r + 1); }, 4500);
  }

  dots.forEach(function (d, k) { d.onclick = function () { show(k); play(); }; });

  var box = document.querySelector('.rslides');
  if (box) {
    box.addEventListener('mouseenter', function () { clearInterval(timer); });
    box.addEventListener('mouseleave', play);
  }

  show(0);
  play();
})();