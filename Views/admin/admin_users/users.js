// Controles de saisie des formulaires add.php et edit.php.
// Si une erreur est trouvee, le formulaire n'est PAS envoye.

// Affiche un message sous le champ (ex: id = "nom" -> <span id="erreur-nom">)
function afficherErreur(id, message) {
  document.getElementById('erreur-' + id).textContent = message;
}

// Appelee quand on clique sur "Ajouter" / "Enregistrer"
function validerFormulaire() {
  var ok = true;

  // On efface d'abord les anciens messages
  afficherErreur('nom', '');
  afficherErreur('prenom', '');
  afficherErreur('email', '');
  afficherErreur('role', '');
  afficherErreur('statut', '');

  // Nom
  var nom = document.getElementById('nom').value.trim();
  if (nom === '') {
    afficherErreur('nom', 'Le nom est obligatoire.');
    ok = false;
  } else if (nom.length < 2 || nom.length > 100) {
    afficherErreur('nom', 'Le nom doit contenir entre 2 et 100 caractères.');
    ok = false;
  } else if (!/^[\p{L} '\-]+$/u.test(nom)) {
    afficherErreur('nom', 'Le nom ne doit contenir que des lettres.');
    ok = false;
  }

  // Prenom
  var prenom = document.getElementById('prenom').value.trim();
  if (prenom === '') {
    afficherErreur('prenom', 'Le prénom est obligatoire.');
    ok = false;
  } else if (prenom.length < 2 || prenom.length > 100) {
    afficherErreur('prenom', 'Le prénom doit contenir entre 2 et 100 caractères.');
    ok = false;
  } else if (!/^[\p{L} '\-]+$/u.test(prenom)) {
    afficherErreur('prenom', 'Le prénom ne doit contenir que des lettres.');
    ok = false;
  }

  // Email : meme format que cote PHP
  var email = document.getElementById('email').value.trim();
  if (email === '') {
    afficherErreur('email', "L'email est obligatoire.");
    ok = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    afficherErreur('email', 'Email invalide.');
    ok = false;
  }

  // Mot de passe : existe seulement dans add.php
  var champPassword = document.getElementById('password');
  if (champPassword !== null) {
    afficherErreur('password', '');
    if (champPassword.value.length < 8) {
      afficherErreur('password', 'Le mot de passe doit contenir au moins 8 caractères.');
      ok = false;
    }
  }

  // Role et statut
  if (document.getElementById('role').value === '') {
    afficherErreur('role', 'Choisissez un rôle.');
    ok = false;
  }
  if (document.getElementById('statut').value === '') {
    afficherErreur('statut', 'Choisissez un statut.');
    ok = false;
  }

  return ok; // true = on envoie, false = on bloque
}

// La confirmation de suppression est geree par assets/js/ui.js (attribut data-confirm du formulaire).
