// AgriTech — comportements d'interface partagés (chargé par les deux head.php)
//   1) Les messages de succès (.alert.success) disparaissent tout seuls après 4 secondes.
//   2) <form data-confirm="Votre question ?"> ouvre un cadre de confirmation (popup du site)
//      à la place de la fenêtre confirm() du navigateur. Option : data-confirm-label="Supprimer".
//   3) Sur téléphone, le menu admin (bande horizontale) défile jusqu'à la page courante.

(function () {
  var DELAI_MESSAGE = 4000; // ms

  // ---------- 1. Messages de succès ----------
  function cacherMessage(el) {
    el.style.maxHeight = el.offsetHeight + 'px'; // point de départ de l'animation
    // petite pause pour que le navigateur prenne en compte la hauteur avant de réduire
    window.requestAnimationFrame(function () {
      el.classList.add('hide');
      setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 500);
    });
  }

  // Retire ?ok=... de l'adresse pour que le message ne revienne pas au rafraîchissement
  function nettoyerAdresse() {
    if (!window.history || !history.replaceState) { return; }
    var url = new URL(window.location.href);
    var changed = false;
    ['ok', 'inscrit', 'deconnecte'].forEach(function (nom) {
      if (url.searchParams.has(nom)) { url.searchParams.delete(nom); changed = true; }
    });
    if (changed) { history.replaceState(null, '', url.pathname + url.search + url.hash); }
  }

  function initMessages() {
    var messages = document.querySelectorAll('.alert.success');
    if (messages.length === 0) { return; }
    messages.forEach(function (el) {
      setTimeout(function () { cacherMessage(el); }, DELAI_MESSAGE);
    });
    nettoyerAdresse();
  }

  // ---------- 2. Cadre de confirmation ----------
  var overlay = null;
  var dernierFocus = null;
  var actionOui = null;

  function construireCadre() {
    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML =
      '<div class="modal-box" role="alertdialog" aria-modal="true" aria-labelledby="modal-titre" aria-describedby="modal-texte">' +
        '<span class="modal-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 10v6M14 10v6"/></svg></span>' +
        '<h3 id="modal-titre">Confirmation</h3>' +
        '<p id="modal-texte"></p>' +
        '<div class="modal-actions">' +
          '<button type="button" class="button outline" data-modal-annuler>Annuler</button>' +
          '<button type="button" class="modal-danger" data-modal-ok>Supprimer</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(overlay);

    overlay.querySelector('[data-modal-annuler]').addEventListener('click', fermerCadre);
    overlay.querySelector('[data-modal-ok]').addEventListener('click', function () {
      var action = actionOui;
      fermerCadre();
      if (action) { action(); }
    });
    // Clic en dehors du cadre = annuler
    overlay.addEventListener('click', function (event) {
      if (event.target === overlay) { fermerCadre(); }
    });
  }

  function ouvrirCadre(message, libelle, onOui) {
    if (overlay === null) { construireCadre(); }
    dernierFocus = document.activeElement;
    actionOui = onOui;
    overlay.querySelector('#modal-texte').textContent = message;
    overlay.querySelector('[data-modal-ok]').textContent = libelle;
    overlay.classList.add('open');
    overlay.querySelector('[data-modal-annuler]').focus(); // le choix sûr est sélectionné par défaut
  }

  function fermerCadre() {
    if (overlay === null) { return; }
    overlay.classList.remove('open');
    actionOui = null;
    if (dernierFocus && dernierFocus.focus) { dernierFocus.focus(); }
  }

  document.addEventListener('keydown', function (event) {
    if (overlay === null || !overlay.classList.contains('open')) { return; }
    if (event.key === 'Escape') { fermerCadre(); }
    if (event.key === 'Tab') { // le focus reste dans le cadre
      var boutons = overlay.querySelectorAll('button');
      var premier = boutons[0];
      var dernier = boutons[boutons.length - 1];
      if (event.shiftKey && document.activeElement === premier) { event.preventDefault(); dernier.focus(); }
      else if (!event.shiftKey && document.activeElement === dernier) { event.preventDefault(); premier.focus(); }
    }
  });

  // Tout formulaire avec data-confirm passe par le cadre avant d'être envoyé
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.hasAttribute || !form.hasAttribute('data-confirm')) { return; }
    event.preventDefault();
    ouvrirCadre(
      form.getAttribute('data-confirm'),
      form.getAttribute('data-confirm-label') || 'Confirmer',
      function () { form.submit(); } // submit() n'appelle pas à nouveau cet écouteur
    );
  });

  // ---------- 3. Menu admin en bande horizontale (téléphone) : la page courante visible ----------
  function montrerLienActif() {
    var actif = document.querySelector('.sidebar nav a.active');
    var menu = actif && actif.parentNode;
    if (!menu || menu.scrollWidth <= menu.clientWidth) { return; } // menu vertical ou tout est visible
    menu.scrollLeft = actif.offsetLeft - menu.offsetLeft - 16;
  }

  function init() {
    initMessages();
    montrerLienActif();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
