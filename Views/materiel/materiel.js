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

  // ---------- listes déroulantes avec recherche : <select data-searchable="Rechercher…"> ----------
  // Ajoute un champ de recherche au-dessus de la liste et ne garde que les options qui contiennent
  // le texte tapé (sans tenir compte des accents ni des majuscules). Sans JS, la liste reste normale.

  function normalize(text) {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
  }

  function makeSearchable(select) {
    var all = Array.prototype.slice.call(select.options); // copie de toutes les options d'origine
    var placeholder = all.length > 0 && all[0].value === '' ? all[0] : null; // « Choisir… » / « Toutes »
    var empty = document.createElement('option');
    empty.disabled = true;
    empty.textContent = 'Aucun résultat';

    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'mat-select-search';
    search.placeholder = select.dataset.searchable || 'Rechercher…';
    search.setAttribute('aria-label', search.placeholder);
    select.insertAdjacentElement('beforebegin', search);

    search.addEventListener('input', function () {
      var term = normalize(search.value);
      var selected = select.value;
      // on reconstruit la liste (cacher des <option> ne marche pas dans tous les navigateurs)
      select.innerHTML = '';
      var matches = all.filter(function (opt) {
        return opt !== placeholder && (term === '' || normalize(opt.textContent).indexOf(term) !== -1);
      });
      if (placeholder) { select.appendChild(placeholder); }
      matches.forEach(function (opt) { select.appendChild(opt); });
      if (matches.length === 0) { select.appendChild(empty); }

      // garder le choix s'il est encore visible ; une seule correspondance = choisie automatiquement
      var stillThere = matches.some(function (opt) { return opt.value === selected; });
      if (matches.length === 1 && term !== '') {
        select.value = matches[0].value;
      } else {
        select.value = stillThere ? selected : (placeholder ? '' : (matches[0] ? matches[0].value : ''));
      }
    });

    // Entrée dans la recherche : choisir la première correspondance au lieu d'envoyer le formulaire
    search.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter') { return; }
      event.preventDefault();
      var first = Array.prototype.find.call(select.options, function (opt) { return opt.value !== '' && !opt.disabled; });
      if (first) { select.value = first.value; }
      select.focus();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('select[data-searchable]').forEach(makeSearchable);

    document.querySelectorAll('form[data-materiel-form]').forEach(function (form) {
      var rule = RULES[form.dataset.materielForm];
      if (!rule) { return; }

      form.addEventListener('submit', function (event) {
        var first = validate(form, rule);
        if (first) {
          event.preventDefault();
          first.focus();
        }
      });

      // Après une première erreur, on revérifie le champ quand l'utilisateur le corrige
      form.addEventListener('change', function () {
        if (form.querySelector('.invalid')) { validate(form, rule); }
      });
    });
  });
})();
