// Contrôle de la date (champ data-date) pour les formulaires de missions.
// Les autres règles (obligatoire, longueur) sont gérées par assets/js/validation.js.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var input = form.querySelector('[data-date]');
      if (!input || input.value === '' || form.querySelector('.invalid')) {
        return; // vide : déjà signalé par validation.js
      }
      // Comparaison en UTC des deux côtés : un minuit local décalerait le jour à l'est de Greenwich
      var date = new Date(input.value + 'T00:00:00Z');
      var message = '';
      if (isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== input.value) {
        message = 'Date invalide.';
      } else if (input.value < '2020-01-01') {
        message = 'La date ne peut pas être avant 2020.';
      }
      if (message !== '') {
        event.preventDefault();
        showFieldError(input, message);
        input.focus();
      }
    });
  });
});

// Capacités d'un drone : nombres bornés et au moins un type
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      form.querySelectorAll('[data-nombre]').forEach(function (input) {
        var bornes = input.dataset.nombre.split(',').map(Number);
        var v = Number(input.value);
        if (input.value !== '' && (v < bornes[0] || v > bornes[1])) {
          showFieldError(input, input.dataset.label + ' doit être entre ' + bornes[0] + ' et ' + bornes[1] + '.');
          event.preventDefault();
        }
      });
      var types = form.querySelector('[data-types]');
      if (types && !types.querySelector('input:checked')) {
        var message = document.createElement('span');
        message.className = 'field-error';
        message.textContent = 'Choisissez au moins un type de mission.';
        types.appendChild(message);
        event.preventDefault();
      }
    });
  });
});

// Ouvre la fenêtre de description d'un drone
document.addEventListener('click', function (event) {
  var bouton = event.target.closest('[data-fenetre]');
  if (bouton) { document.getElementById(bouton.dataset.fenetre).showModal(); }
});
