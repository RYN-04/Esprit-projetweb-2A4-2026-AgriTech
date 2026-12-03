// AgriTech — contrôles de saisie du module Matériel (mêmes règles que MaterielController.php
// et CategorieMaterielController.php). Formulaires : <form data-materiel-form="categorie|materiel|filtre" novalidate>.
// Si une erreur est trouvée, le formulaire n'est PAS envoyé. Le contrôle PHP reste obligatoire
// (unicité des noms et existence en base sont vérifiées par PHP uniquement).

(function () {
  'use strict';

  var ETATS = ['Neuf', 'Bon état', 'Usé', 'En panne', 'En réparation'];
  var DATE_MIN = '1950-01-01';
  var NAME_PATTERN = /^[\p{L}\p{N} '\-&,.()\/]+$/u; // lettres, chiffres, espace et ' - & , . ( ) /

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function todayString() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  // true si "AAAA-MM-JJ" est une vraie date (refuse 2023-02-30)
  function isValidDate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) { return false; }
    var p = value.split('-').map(Number);
    var d = new Date(p[0], p[1] - 1, p[2]);
    return d.getFullYear() === p[0] && d.getMonth() === p[1] - 1 && d.getDate() === p[2];
  }

  function valueOf(form, name) {
    var input = form.elements[name];
    return input ? input.value.trim() : '';
  }

  // Nom obligatoire de min à max caractères, caractères autorisés uniquement
  function checkName(value, label, min, max) {
    if (value === '') { return label + ' est obligatoire.'; }
    if (value.length < min || value.length > max) {
      return 'Le nom doit contenir entre ' + min + ' et ' + max + ' caractères.';
    }
    if (!NAME_PATTERN.test(value)) { return 'Le nom contient des caractères non autorisés.'; }
    return '';
  }

  // Identifiant d'une liste déroulante : entier > 0
  function isId(value) { return /^[1-9]\d*$/.test(value); }

  // ---------- règles par formulaire : retournent { nomDuChamp: message } ----------

  var RULES = {
    categorie: function (form) {
      var errors = {};
      var msg = checkName(valueOf(form, 'nom_categorie'), 'Le nom de la catégorie', 2, 100);
      if (msg) { errors.nom_categorie = msg; }
      if (valueOf(form, 'description').length > 255) {
        errors.description = 'La description doit contenir au maximum 255 caractères.';
      }
      return errors;
    },

    materiel: function (form) {
      var errors = {};
      // propriétaire : seulement sur le formulaire d'ajout admin
      if (form.elements.id_user && !isId(valueOf(form, 'id_user'))) {
        errors.id_user = 'Choisissez un propriétaire valide (compte actif).';
      }
      var msg = checkName(valueOf(form, 'nom'), 'Le nom du matériel', 2, 150);
      if (msg) { errors.nom = msg; }
      if (!isId(valueOf(form, 'id_categorie'))) { errors.id_categorie = 'Choisissez une catégorie valide.'; }
      if (ETATS.indexOf(valueOf(form, 'etat')) === -1) { errors.etat = 'Choisissez un état valide.'; }

      var date = valueOf(form, 'date_acquisition');
      var dateInput = form.elements.date_acquisition;
      var today = (dateInput && dateInput.max) ? dateInput.max : todayString(); // date du serveur
      if (date === '') {
        errors.date_acquisition = "La date d'acquisition est obligatoire.";
      } else if (!isValidDate(date)) {
        errors.date_acquisition = 'Date invalide.';
      } else if (date > today) {
        errors.date_acquisition = "La date d'acquisition ne peut pas être dans le futur.";
      } else if (date < DATE_MIN) {
        errors.date_acquisition = "La date d'acquisition doit être après le 01/01/1950.";
      }
      return errors;
    },

    filtre: function (form) {
      var errors = {};
      if (valueOf(form, 'q').length > 150) { errors.q = 'Recherche trop longue (150 caractères maximum).'; }
      return errors;
    }
  };

  // ---------- affichage des erreurs ----------

  function clearErrors(form) {
    // enlève aussi les messages écrits par PHP
    form.querySelectorAll('.field-error').forEach(function (el) { el.remove(); });
    form.querySelectorAll('.invalid').forEach(function (el) { el.classList.remove('invalid'); });
  }

  function showError(input, message) {
    input.classList.add('invalid');
    if (input._combo) { input._combo.classList.add('invalid'); } // liste personnalisée : bordure rouge sur le bouton
    var span = document.createElement('span');
    span.className = 'field-error';
    span.textContent = message;
    input.insertAdjacentElement('afterend', span);
  }

  function validate(form, rule) {
    clearErrors(form);
    var errors = rule(form);
    var first = null;
    Object.keys(errors).forEach(function (name) {
      var input = form.elements[name];
      if (!input) { return; }
      showError(input, errors[name]);
      if (!first) { first = input; }
    });
    return first;
  }

  // ---------- liste déroulante personnalisée avec recherche : <select data-searchable="Rechercher…"> ----------
  // Le vrai <select> reste dans la page (caché) : c'est lui qui est envoyé au serveur et vérifié par PHP.
  // On affiche à sa place un bouton + un panneau avec un champ de recherche et la liste des options.
  // Clavier : ↑ ↓ pour se déplacer, Entrée pour choisir, Échap pour fermer. Sans JS : liste normale.

  function normalize(text) {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  }

  // Texte de l'option avec la partie recherchée surlignée (nœuds texte uniquement : pas de HTML injecté)
  function highlight(li, text, term) {
    var pos = term === '' ? -1 : normalize(text).indexOf(term);
    if (pos === -1) { li.textContent = text; return; }
    var mark = document.createElement('mark');
    mark.textContent = text.slice(pos, pos + term.length);
    li.appendChild(document.createTextNode(text.slice(0, pos)));
    li.appendChild(mark);
    li.appendChild(document.createTextNode(text.slice(pos + term.length)));
  }

  var comboCount = 0;

  function makeCombo(select) {
    comboCount += 1;
    var listId = 'mat-combo-list-' + comboCount;

    var wrap = document.createElement('div');
    wrap.className = 'mat-combo';
    select.parentNode.insertBefore(wrap, select);

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'mat-combo-btn';
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');

    var panel = document.createElement('div');
    panel.className = 'mat-combo-panel';
    panel.hidden = true;

    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'mat-combo-search';
    search.placeholder = select.dataset.searchable || 'Rechercher…';
    search.setAttribute('aria-label', search.placeholder);
    search.setAttribute('aria-controls', listId);
    search.autocomplete = 'off';

    var list = document.createElement('ul');
    list.className = 'mat-combo-list';
    list.id = listId;
    list.setAttribute('role', 'listbox');

    panel.appendChild(search);
    panel.appendChild(list);
    wrap.appendChild(button);
    wrap.appendChild(select); // les messages d'erreur s'affichent juste après le select, donc sous le bouton
    wrap.appendChild(panel);
    select.classList.add('mat-combo-native');
    select.tabIndex = -1;
    select._combo = button; // utilisé par la validation (focus + bordure rouge)

    var items = [];  // options affichées : [{ li, value }]
    var active = -1; // index de l'option surlignée

    function updateButton() {
      var opt = select.options[select.selectedIndex];
      button.textContent = opt ? opt.textContent : '';
      button.classList.toggle('is-placeholder', !select.value);
    }

    function setActive(index) {
      if (items.length === 0) { active = -1; return; }
      active = Math.max(0, Math.min(index, items.length - 1));
      items.forEach(function (item, i) { item.li.classList.toggle('active', i === active); });
      items[active].li.scrollIntoView({ block: 'nearest' });
    }

    function render() {
      var term = normalize(search.value.trim());
      list.innerHTML = '';
      items = [];
      Array.prototype.forEach.call(select.options, function (opt) {
        var text = opt.textContent;
        // l'option vide (« Choisir… » / « Toutes ») n'est proposée que sans recherche
        var hidden = opt.value === '' ? term !== '' : normalize(text).indexOf(term) === -1;
        if (hidden) { return; }
        var li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', opt.value === select.value ? 'true' : 'false');
        if (opt.value === '') { li.className = 'is-placeholder'; }
        highlight(li, text, term);
        li.addEventListener('mousedown', function (event) { event.preventDefault(); }); // garde le focus dans la recherche
        li.addEventListener('click', function () { choose(opt.value); });
        list.appendChild(li);
        items.push({ li: li, value: opt.value });
      });
      if (items.length === 0) {
        var none = document.createElement('li');
        none.className = 'mat-combo-empty';
        none.textContent = 'Aucun résultat';
        list.appendChild(none);
      }
      var current = -1;
      items.forEach(function (item, i) { if (item.value === select.value) { current = i; } });
      setActive(term !== '' || current === -1 ? 0 : current);
    }

    function open() {
      if (!panel.hidden) { return; }
      panel.hidden = false;
      wrap.classList.add('open');
      button.setAttribute('aria-expanded', 'true');
      search.value = '';
      render();
      search.focus();
    }

    function close(focusButton) {
      if (panel.hidden) { return; }
      panel.hidden = true;
      wrap.classList.remove('open');
      button.setAttribute('aria-expanded', 'false');
      if (focusButton) { button.focus(); }
    }

    function choose(value) {
      if (select.value !== value) {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      updateButton();
      close(true);
    }

    button.addEventListener('click', function () {
      if (panel.hidden) { open(); } else { close(true); }
    });
    button.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        open();
      } else if (event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey) {
        open(); // taper une lettre sur le bouton commence la recherche
      }
    });

    search.addEventListener('input', render);
    search.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown') { event.preventDefault(); setActive(active + 1); }
      else if (event.key === 'ArrowUp') { event.preventDefault(); setActive(active - 1); }
      else if (event.key === 'Enter') { // choisir, sans envoyer le formulaire
        event.preventDefault();
        if (active >= 0) { choose(items[active].value); }
      } else if (event.key === 'Escape') { event.preventDefault(); close(true); }
      else if (event.key === 'Tab') { close(false); }
    });

    // le menu est dans un <label> : sans ceci, un clic dans le panneau serait renvoyé au bouton (réouverture)
    panel.addEventListener('click', function (event) {
      if (event.target !== search) { event.preventDefault(); }
    });

    // clic en dehors = fermer
    document.addEventListener('mousedown', function (event) {
      if (!wrap.contains(event.target)) { close(false); }
    });
    select.addEventListener('change', updateButton);
    updateButton();
  }

  // ---------- confort d'utilisation ----------

  // Formulaire d'ajout (<details class="mat-add">) : replié sur petit écran pour voir la liste d'abord,
  // sauf s'il contient des erreurs à corriger (data-keep-open). Sans JS il reste ouvert.
  function initAddPanel() {
    var panel = document.querySelector('details.mat-add');
    if (!panel) { return; }
    // replié quand il n'est pas à côté de la liste (une seule colonne : téléphone, tablette)
    var layout = panel.closest('.mat-layout');
    var oneColumn = layout && getComputedStyle(layout).gridTemplateColumns.split(' ').length === 1;
    if (oneColumn && !panel.hasAttribute('data-keep-open')) {
      panel.open = false;
    }
    // Boutons « Ajouter » : ouvrir le panneau, y aller et placer le curseur dans le premier champ
    document.querySelectorAll('[data-open-add]').forEach(function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();
        panel.open = true;
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var first = panel.querySelector('.mat-combo-btn, input:not([type=hidden]), textarea');
        if (first) { setTimeout(function () { first.focus({ preventScroll: true }); }, 300); }
      });
    });
  }

  // Compteur de caractères sous un <textarea data-counter maxlength="…">
  function initCounters() {
    document.querySelectorAll('textarea[data-counter]').forEach(function (area) {
      var max = Number(area.getAttribute('maxlength')) || 0;
      if (!max) { return; }
      var counter = document.createElement('span');
      counter.className = 'mat-counter';
      counter.setAttribute('aria-live', 'polite');
      area.insertAdjacentElement('afterend', counter);
      function update() {
        counter.textContent = area.value.length + ' / ' + max;
        counter.classList.toggle('over', area.value.length > max);
      }
      area.addEventListener('input', update);
      update();
    });
  }

  // Filtres : appliqués dès qu'une liste change (le bouton « Filtrer » reste pour la recherche texte et sans JS)
  function initAutoFilters() {
    document.querySelectorAll('form.mat-filters').forEach(function (form) {
      form.addEventListener('change', function (event) {
        if (event.target.tagName === 'SELECT') { form.requestSubmit ? form.requestSubmit() : form.submit(); }
      });
    });
  }

  // Formulaire de commande : la date ne concerne que la réservation, le total suit la quantité
  function initCommande() {
    var form = document.querySelector('form[data-materiel-form="commande"]');
    if (!form) { return; }
    var prix = Number(form.dataset.prix) || 0;
    var dateField = form.querySelector('[data-reservation-only]');
    var total = form.querySelector('[data-total]');
    var format = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function typeChoisi() {
      var checked = form.querySelector('input[name="type_commande"]:checked');
      return checked ? checked.value : '';
    }
    function update() {
      if (dateField) { dateField.classList.toggle('mat-hidden', typeChoisi() !== 'reservation'); }
      var q = parseInt(form.elements.quantite.value, 10);
      if (total) { total.textContent = format.format(prix * (q > 0 ? q : 0)).replace(/ | /g, ' ') + ' TND'; }
    }
    form.addEventListener('change', update);
    form.elements.quantite.addEventListener('input', update);
    update();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('select[data-searchable]').forEach(makeCombo);
    initCommande();
    initAddPanel();
    initCounters();
    initAutoFilters();

    document.querySelectorAll('form[data-materiel-form]').forEach(function (form) {
      var rule = RULES[form.dataset.materielForm];
      if (!rule) { return; }

      form.addEventListener('submit', function (event) {
        var first = validate(form, rule);
        if (first) {
          event.preventDefault();
          (first._combo || first).focus();
        }
      });

      // Après une première erreur, on revérifie le champ quand l'utilisateur le corrige
      form.addEventListener('change', function () {
        if (form.querySelector('.invalid')) { validate(form, rule); }
      });
    });
  });
})();
