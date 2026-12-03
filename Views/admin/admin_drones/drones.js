// Contrôle de la date (champ data-date) pour les formulaires de missions.
// Les autres règles (obligatoire, longueur) sont gérées par assets/js/validation.js.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var input = form.querySelector('[data-date]');
      if (!input || input.value === '' || form.querySelector('.invalid')) {
        return; // vide : déjà signalé par validation.js
      }
      var date = new Date(input.value + 'T00:00:00');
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
