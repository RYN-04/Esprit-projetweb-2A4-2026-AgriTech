// AgriTech — menu mobile + apparition au défilement (aucune logique métier)
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', function () {
  var header = document.querySelector('.site-header');
  var toggle = document.querySelector('.nav-toggle');
  if (header && toggle) {
    toggle.addEventListener('click', function () {
      var open = header.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  var items = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) {
    items.forEach(function (el) { el.classList.add('in'); });
    return;
  }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.15 });
  items.forEach(function (el) {
    el.style.transitionDelay = (el.dataset.delay || 0) + 'ms';
    io.observe(el);
  });
});

// Menu utilisateur et cloche de notifications : se ferment quand on clique en dehors (ou avec Échap),
// et un seul des deux est ouvert à la fois
document.addEventListener('click', function (e) {
  document.querySelectorAll('.user-menu[open], .notif-menu[open]').forEach(function (menu) {
    if (!menu.contains(e.target)) { menu.removeAttribute('open'); }
  });
});
document.addEventListener('keydown', function (e) {
  if (e.key !== 'Escape') { return; }
  document.querySelectorAll('.user-menu[open], .notif-menu[open]').forEach(function (menu) {
    menu.removeAttribute('open');
    var summary = menu.querySelector('summary');
    if (summary) { summary.focus(); }
  });
});
