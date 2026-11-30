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

// Menu utilisateur : se ferme quand on clique en dehors
document.addEventListener('click', function (e) {
  var menu = document.querySelector('.user-menu[open]');
  if (menu && !menu.contains(e.target)) { menu.removeAttribute('open'); }
});
