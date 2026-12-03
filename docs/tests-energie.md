# Tests manuels — module Énergie (à faire sur XAMPP)

Prérequis : `schema.sql` + `seed.sql` importés (base déjà installée : importer aussi `migration_energie_categories.sql`), 1 admin (`admin@agritech.tn`) et 2 agriculteurs (A et B) créés via l'inscription.

## Admin (`Views/admin/admin_energie/energies.php`)
- [ ] Ajouter, modifier, supprimer une source (catégorie = Durable ou Non durable) ; elle apparaît « Partagée » chez les agriculteurs.
- [ ] Nom vide, 1 caractère, 101 caractères, catégorie ou type vide → erreur JS (formulaire non envoyé) puis erreur PHP (JS désactivé).
- [ ] Supprimer une source utilisée par un enregistrement → « Impossible de supprimer: déjà utilisée ».
- [ ] La colonne « Propriétaire » montre « Partagée (admin) » ou le nom de l'agriculteur.
- [ ] Menu admin « Gestion de l'énergie » ouvre cette page.
- [ ] Dashboard : « Énergie totale » = somme des kWh produits, kWh consommés en dessous.

## Agriculteur — sources (`Views/energie/sources.php`)
- [ ] A ajoute « Panneau ferme A » : A le voit « Ma source » (modifier / supprimer) ; B ne le voit pas.
- [ ] Les sources de l'admin sont « Partagées » : pas de boutons modifier / supprimer.
- [ ] Même erreurs de saisie que côté admin (JS puis PHP).

## Agriculteur — enregistrements (`Views/energie/installations.php`)
- [ ] Ajouter Production et Consommation valides (quantité `125,5` et `125.50` acceptées), avec une source partagée et avec une de ses sources.
- [ ] Refusés (JS puis PHP) : type vide, énergie vide, quantité `0`, `-3`, `abc`, `12.345`, date vide, date future, `2025-02-29`.
- [ ] Liste : filtre type, énergie, dates ; « Du » > « Au » → erreur ; tri sur chaque colonne triable ; Réinitialiser.
- [ ] Totaux production / consommation / solde suivent les filtres.
- [ ] Modifier et supprimer (popup de confirmation) ses propres enregistrements.

## Sécurité
- [ ] Visiteur sur `Views/energie/installations.php` → page de connexion.
- [ ] Agriculteur sur `Views/admin/admin_energie/energies.php` → 403.
- [ ] A ouvre `edit.php?id=<enregistrement de B>` ou `source_edit.php?id=<source de B>` → « introuvable » ; POST de suppression avec cet id → rien ne change.
- [ ] B ne peut pas enregistrer une opération avec la source privée de A (formulaire forgé) → « source d'énergie valide ».
- [ ] A ne peut ni modifier ni supprimer une source partagée.
- [ ] POST sans jeton CSRF (add / edit / delete) → refusé ; `delete.php?id=1` en GET → rien n'est supprimé.
- [ ] `?tri=n'importe quoi` ou `?id_energie[]=1` dans l'adresse → pas d'erreur affichée.

## Catégories, « Autres » et notifications (v2)
- [ ] Admin > onglet « Catégories » : ajouter, modifier, supprimer ; nom vide / 1 caractère / doublon → erreur (JS puis PHP) ; supprimer une catégorie utilisée → « Impossible de supprimer ».
- [ ] Les formulaires d'ajout / modification s'ouvrent sur leur propre page, centrée (`energie_add.php`, `categorie_add.php`, `source_add.php`, `add.php`).
- [ ] Agriculteur > « Mes sources » > « + Nouvelle source » : choisir « Autres… » fait apparaître le champ « nouvelle catégorie » ; vide → erreur ; rempli → la catégorie est créée et apparaît dans la liste normale (et côté admin).
- [ ] « Autres… » avec un nom de catégorie qui existe déjà → la catégorie existante est réutilisée (pas de doublon, pas d'erreur).
- [ ] Notification admin (cloche + page Notifications) quand un agriculteur ajoute une source / crée une catégorie.
- [ ] Notification agriculteur quand l'admin ajoute une source partagée, ou modifie / supprime une de ses sources.
- [ ] Date du jour acceptée à toute heure (fuseau Africa/Tunis) ; date de demain refusée.
