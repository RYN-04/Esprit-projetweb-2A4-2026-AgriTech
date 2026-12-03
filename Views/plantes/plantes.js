// AgriTech — contrôles de saisie du module Plantes (mêmes règles que PlanteController.php).
// Formulaires : <form data-plante-form="plante|traitement|filtre" novalidate>.
// Si une erreur est trouvée, le formulaire n'est PAS envoyé. Le contrôle PHP reste obligatoire
// (doublon de nom, délai de 7 jours entre traitements et existence en base sont vérifiés par PHP uniquement).

(function () {
  'use strict';

  var TYPES = ['legume', 'fruit', 'cereale', 'aromatique', 'autre'];
  var STATUTS = ['planifie', 'effectue', 'annule'];
  var NOM = { min: 2, max: 150 };
  var DESC_PLANTE_MAX = 500;
  var DESC_TRAITEMENT = { min: 3, max: 500 };

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function todayString() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  // true si "AAAA-MM-JJ" est une vraie date (refuse 2026-02-30)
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

  // Identifiant d'une liste déroulante : entier > 0
  function isId(value) { return /^[1-9]\d*$/.test(value); }

  // ---------- règles par formulaire : retournent { nomDuChamp: message } ----------

  var RULES = {
    plante: function (form) {
      var errors = {};

      // agriculteur : seulement sur le formulaire d'ajout admin
      if (form.elements.id_user && !isId(valueOf(form, 'id_user'))) {
        errors.id_user = 'Choisissez un agriculteur valide.';
      }

      var nom = valueOf(form, 'nom');
      if (nom === '') {
        errors.nom = 'Le nom est obligatoire.';
      } else if (nom.length < NOM.min || nom.length > NOM.max) {
        errors.nom = 'Le nom doit contenir entre ' + NOM.min + ' et ' + NOM.max + ' caractères.';
      }

      var type = valueOf(form, 'type');
      if (type === '') {
        errors.type = 'Le type est obligatoire.';
      } else if (TYPES.indexOf(type) === -1) {
        errors.type = 'Type invalide.';
      }

      if (valueOf(form, 'description').length > DESC_PLANTE_MAX) {
        errors.description = 'La description ne doit pas dépasser ' + DESC_PLANTE_MAX + ' caractères.';
      }
      return errors;
    },

    traitement: function (form) {
      var errors = {};
      var today = todayString();

      if (!isId(valueOf(form, 'id_plante'))) {
        errors.id_plante = 'Choisissez une plante valide.';
      }

      var description = valueOf(form, 'description');
      if (description === '') {
        errors.description = 'La description est obligatoire.';
      } else if (description.length < DESC_TRAITEMENT.min || description.length > DESC_TRAITEMENT.max) {
        errors.description = 'La description doit contenir entre ' + DESC_TRAITEMENT.min + ' et ' + DESC_TRAITEMENT.max + ' caractères.';
      }

      var statut = valueOf(form, 'statut');
      var ancienStatut = form.getAttribute('data-ancien-statut') || '';
      if (statut === '') {
        errors.statut = 'Le statut est obligatoire.';
      } else if (STATUTS.indexOf(statut) === -1) {
        errors.statut = 'Statut invalide.';
      } else if (ancienStatut === 'effectue' && statut === 'planifie') {
        errors.statut = 'Un traitement effectué ne peut pas redevenir « Planifié ».';
      }

      var date = valueOf(form, 'date_traitement');
      if (date === '') {
        errors.date_traitement = 'La date est obligatoire.';
      } else if (!isValidDate(date)) {
        errors.date_traitement = 'Date invalide.';
      } else if (statut === 'planifie' && date < today) {
        errors.date_traitement = 'Un traitement planifié ne peut pas être dans le passé.';
      } else if (statut === 'effectue' && date > today) {
        errors.date_traitement = 'Un traitement effectué ne peut pas avoir une date future.';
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

  document.querySelectorAll('form[data-plante-form]').forEach(function (form) {
    var rule = RULES[form.getAttribute('data-plante-form')];
    if (!rule) { return; }
    form.addEventListener('submit', function (event) {
      var first = validate(form, rule);
      if (first) {
        event.preventDefault();
        event.stopImmediatePropagation();
        first.focus();
      }
    });
  });
})();
