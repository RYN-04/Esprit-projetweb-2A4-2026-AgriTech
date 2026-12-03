// AgriTech — contrôles de saisie du module Énergie (même règles que EnergieController.php).
// Formulaires : <form data-energie-form="categorie|energie|record|filtre" novalidate>.
// Si une erreur est trouvée, le formulaire n'est PAS envoyé. Le contrôle PHP reste obligatoire.

(function () {
  'use strict';

  var TYPES_OPERATION = ['Production', 'Consommation'];
  var QUANTITE_MAX = 99999999.99;

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function todayString() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  // true si "AAAA-MM-JJ" est une vraie date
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

  // Nom de 2 à max caractères
  function checkName(value, label, max) {
    if (value === '') { return label + ' est obligatoire.'; }
    if (value.length < 2 || value.length > max) {
      return label + ' doit contenir entre 2 et ' + max + ' caractères.';
    }
    return '';
  }

  // ---------- règles par formulaire : retournent { nomDuChamp: message } ----------

  var RULES = {
    categorie: function (form) {
      var errors = {};
      var msg = checkName(valueOf(form, 'nom_categorie'), 'Le nom', 100);
      if (msg) { errors.nom_categorie = msg; }
      return errors;
    },

    energie: function (form) {
      var errors = {};
      var msg = checkName(valueOf(form, 'nom_energie'), 'Le nom', 100);
      if (msg) { errors.nom_energie = msg; }
      var choix = valueOf(form, 'id_categorie');
      if (choix === '') {
        errors.id_categorie = 'Choisissez une catégorie valide.';
      } else if (choix === 'autres') {
        // « Autres » : le nom de la nouvelle catégorie est obligatoire
        msg = checkName(valueOf(form, 'nouvelle_categorie'), 'Le nom de la catégorie', 100);
        if (msg) { errors.nouvelle_categorie = msg; }
      }
      msg = checkName(valueOf(form, 'type'), 'Le type', 50);
      if (msg) { errors.type = msg; }
      return errors;
    },

    record: function (form) {
      var errors = {};
      if (TYPES_OPERATION.indexOf(valueOf(form, 'type_operation')) === -1) {
        errors.type_operation = 'Choisissez « Production » ou « Consommation ».';
      }
      if (valueOf(form, 'id_energie') === '') {
        errors.id_energie = "Choisissez une source d'énergie valide.";
      }

      var raw = valueOf(form, 'quantite').replace(',', '.');
      if (!/^\d{1,8}(\.\d{1,2})?$/.test(raw) || Number(raw) <= 0 || Number(raw) > QUANTITE_MAX) {
        errors.quantite = 'La quantité doit être un nombre supérieur à 0 (2 décimales maximum).';
      }

      var date = valueOf(form, 'date_operation');
      var dateInput = form.elements.date_operation;
      var today = (dateInput && dateInput.max) ? dateInput.max : todayString();
      if (date === '') {
        errors.date_operation = 'La date est obligatoire.';
      } else if (!isValidDate(date)) {
        errors.date_operation = 'Date invalide.';
      } else if (date > today) {
        errors.date_operation = 'La date ne peut pas être dans le futur.';
      }
      return errors;
    },

    filtre: function (form) {
      var errors = {};
      var debut = valueOf(form, 'date_debut');
      var fin = valueOf(form, 'date_fin');
      if (debut !== '' && !isValidDate(debut)) { errors.date_debut = 'Date invalide.'; }
      if (fin !== '' && !isValidDate(fin)) { errors.date_fin = 'Date invalide.'; }
      if (!errors.date_debut && !errors.date_fin && debut !== '' && fin !== '' && debut > fin) {
        errors.date_fin = 'La date de fin doit être après la date de début.';
      }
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

  // Liste des catégories : « Autres » affiche le champ « nouvelle catégorie », les autres choix le cachent
  function setupAutres(form) {
    var select = form.elements.id_categorie;
    var zone = form.querySelector('.js-autre');
    if (!select || !zone || select.tagName !== 'SELECT') { return; }

    function update() {
      var show = select.value === 'autres';
      zone.hidden = !show;
      if (show) { form.elements.nouvelle_categorie.focus(); }
    }
    select.addEventListener('change', update);
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-energie-form]').forEach(function (form) {
      var rule = RULES[form.dataset.energieForm];
      if (!rule) { return; }

      if (form.dataset.energieForm === 'energie') { setupAutres(form); }

      form.addEventListener('submit', function (event) {
        clearErrors(form);
        var errors = rule(form);
        var first = null;

        Object.keys(errors).forEach(function (name) {
          var input = form.elements[name];
          if (!input) { return; }
          showError(input, errors[name]);
          if (!first) { first = input; }
        });

        if (first) {
          event.preventDefault();
          first.focus();
        }
      });
    });
  });
})();
