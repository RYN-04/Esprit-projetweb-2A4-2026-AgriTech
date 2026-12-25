<?php
// Clé Stripe partagée par toute l'équipe : ce fichier est sur GitHub, rien à configurer sur chaque ordinateur.
//
// ⚠️ Le dépôt est PUBLIC : tout le monde peut lire cette clé.
//   - UNIQUEMENT une clé de TEST (sk_test_...), d'un compte Stripe créé seulement pour ce projet.
//   - JAMAIS une clé réelle (sk_live_...) : l'application la refuse, mais elle serait déjà publiée.
// La clé : https://dashboard.stripe.com/test/apikeys -> « Secret key ». Guide : docs/stripe.md
return [
    'secret_key'     => 'sk_test_51PEeCARoAQP6LgSx8iqYRkstdYVR0oiDnqncGFJ39fCn3MS5FIVgCy7mbu9jShaWxDc3vjZzUR68357GWQzojA1c00jNNJexqa',  // coller la clé sk_test_... entre les guillemets
    'webhook_secret' => '',  // laisser vide (facultatif, voir docs/stripe.md)
];
