// AgriTech — module Forum : bouton « Copier le lien » + contrôles de saisie (mêmes règles que PublicationController.php
// et CommentaireController.php). Formulaires : <form data-forum-form="publication|commentaire|filtre" novalidate>.
// Si une erreur est trouvée, le formulaire n'est PAS envoyé. Le contrôle PHP reste obligatoire
// (limite de publications, doublons, existence en base et type MIME réel sont vérifiés par PHP uniquement).

(function () {
  'use strict';

  var CONTENU_PUBLICATION = { min: 10, max: 2000 };
  var CONTENU_COMMENTAIRE = { min: 2, max: 500 };
  var IMAGE_MAX = 2097152; // 2 Mo
  var IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
  var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

  function valueOf(form, name) {
    var input = form.elements[name];
    return input ? input.value.trim() : '';
  }

  // Mots interdits : la liste vient de PHP (attribut data-mots-interdits), une seule source
  function motsInterdits(form) {
    try { return JSON.parse(form.getAttribute('data-mots-interdits') || '[]'); } catch (e) { return []; }
  }

  function hasBannedWord(text, words) {
    var lower = text.toLowerCase();
    return words.some(function (word) {
      var escaped = word.toLowerCase().replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      return new RegExp('(^|[^\\p{L}\\p{N}])' + escaped + '(?![\\p{L}\\p{N}])', 'u').test(lower);
    });
  }

  // Texte obligatoire entre min et max caractères, sans mot interdit
  function checkText(form, label, limits) {
    var text = valueOf(form, 'contenu');
    if (text === '') { return label + ' est obligatoire.'; }
    if (text.length < limits.min || text.length > limits.max) {
      return label + ' doit contenir entre ' + limits.min + ' et ' + limits.max + ' caractères.';
    }
    if (hasBannedWord(text, motsInterdits(form))) {
      return 'Votre texte contient un mot interdit. Merci de rester respectueux.';
    }
    return '';
  }

  // ---------- règles par formulaire : retournent { nomDuChamp: message } ----------

  var RULES = {
    publication: function (form) {
      var errors = {};
      var msg = checkText(form, 'Le contenu', CONTENU_PUBLICATION);
      if (msg) { errors.contenu = msg; }

      var input = form.elements.image;
      if (input && input.files && input.files.length > 0) {
        var file = input.files[0];
        var extension = file.name.split('.').pop().toLowerCase();
        if (IMAGE_EXTENSIONS.indexOf(extension) === -1 || IMAGE_TYPES.indexOf(file.type) === -1) {
          errors.image = 'Format refusé : utilisez une image JPG, PNG ou WEBP.';
        } else if (file.size > IMAGE_MAX) {
          errors.image = "L'image est trop lourde (2 Mo maximum).";
        }
      }
      return errors;
    },

    commentaire: function (form) {
      var errors = {};
      // publication : seulement sur le formulaire d'ajout admin
      if (form.elements.id_publication && !/^[1-9]\d*$/.test(valueOf(form, 'id_publication'))) {
        errors.id_publication = 'Choisissez une publication valide.';
      }
      var msg = checkText(form, 'Le commentaire', CONTENU_COMMENTAIRE);
      if (msg) { errors.contenu = msg; }
      return errors;
    },

    filtre: function (form) {
      var errors = {};
      if (valueOf(form, 'q').length > 150) { errors.q = 'Recherche trop longue (150 caractères maximum).'; }
      return errors;
    }
  };

  // ---------- bouton « Partager » : copier le lien et fermer le menu ----------

  document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      var text = button.getAttribute('data-copy');
      var original = button.textContent;
      function done() {
        button.textContent = 'Lien copié ✓';
        setTimeout(function () { button.textContent = original; }, 1800);
      }
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
        return;
      }
      // anciens navigateurs / http : on copie via un champ temporaire
      var field = document.createElement('textarea');
      field.value = text;
      field.style.position = 'fixed';
      field.style.opacity = '0';
      document.body.appendChild(field);
      field.select();
      try { document.execCommand('copy'); done(); } catch (e) { window.prompt('Copiez ce lien :', text); }
      document.body.removeChild(field);
    });
  });

  // un clic ailleurs ferme les menus « Partager » et « ⋯ » ouverts
  document.addEventListener('click', function (event) {
    document.querySelectorAll('details.forum-share[open], details.forum-menu[open]').forEach(function (menu) {
      if (!menu.contains(event.target)) { menu.removeAttribute('open'); }
    });
  });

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

  document.querySelectorAll('form[data-forum-form]').forEach(function (form) {
    var rule = RULES[form.getAttribute('data-forum-form')];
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
