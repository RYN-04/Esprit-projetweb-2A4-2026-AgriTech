# Tests manuels — module Matériel (CategorieMateriel ⟶ Materiel ⟶ CommandeMateriel, NotificationMateriel)

Prérequis : `schema.sql` + `seed.sql` importés (ou `migration_materiel.sql` puis `migration_boutique.sql` sur une base existante), comptes de test de `seed.sql` : admin `admin@agritech.tn`, agriculteurs A = `sami@agritech.tn` et B = `leila@agritech.tn` (voir README, « Test accounts »).
Guide pas à pas (étapes + résultats attendus) : [`guide-tests-materiel.md`](guide-tests-materiel.md).
✅ = testé sur XAMPP (phase 1 le 30/11/2026, boutique le 01/12/2026 : navigateur + requêtes forgées + tests PHP en ligne de commande). Une case sans ✅ n'a pas encore été testée.

## Admin — catégories (`Views/admin/admin_materiel/categories.php`)
- [x] ✅ Ajouter, modifier, supprimer une catégorie (avec ou sans description).
- [x] ✅ Nom vide, 1 caractère, caractères interdits (`<i>`), description > 255 → erreur JS (formulaire non envoyé) puis erreur PHP (JS désactivé / requête forgée).
- [x] ✅ RM1 : `  TRACTEURS ` alors que « Tracteurs » existe → « Une catégorie porte déjà ce nom. »
- [x] ✅ RM2 : bouton Supprimer désactivé si la catégorie est utilisée ; POST forgé → « Impossible de supprimer cette catégorie… ».
- [x] ✅ Colonnes « Matériels » / « En panne » calculées par `LEFT JOIN` + `GROUP BY` ; recherche et tri.

## Admin — annonces (`Views/admin/admin_materiel/materiels.php`)
- [x] ✅ Pas de formulaire d'ajout dans l'espace administrateur (RM18) ; liste avec catégorie, propriétaire, prix, stock, mode ; compteurs rupture / stock bas / ventes / réservations / montant.
- [x] ✅ Modifier : prix `2 150,75` et stock enregistrés, propriétaire inchangé (RM7) ; prix `-5`, stock `abc`, mode `troc` → erreurs PHP.
- [x] ✅ Supprimer un matériel avec une réservation en cours → refusé (RM17).

## Admin — commandes (`Views/admin/admin_materiel/commandes.php`)
- [x] ✅ Liste de toutes les commandes (acheteur, vendeur, montant, statut), compteurs.
- [x] ✅ Annuler une réservation en cours → stock rendu, vendeur et acheteur notifiés.
- [x] ✅ Recherche (matériel, acheteur ou vendeur), filtres type / statut, tri par montant, paramètres forgés ignorés.

## Admin — export PDF / Excel (`export.php`) — 07/12/2026
- [x] ✅ 6 exports (annonces, catégories, commandes × PDF, Excel) téléchargés avec le bon type et un nom de fichier daté.
- [x] ✅ PDF relus par un lecteur PDF (pymupdf) : accents corrects, filtres et tri dans l'en-tête, total ; 90 lignes → 4 pages, en-tête répété, « Page x / 4 ».
- [x] ✅ Excel : archive et XML valides, prix en nombres, filtre automatique sur l'en-tête.
- [x] ✅ Les boutons transmettent les filtres et le tri de la page (et pas `ok=` / `erreur=`).
- [x] ✅ Agriculteur → 403, visiteur → connexion, type inconnu → retour à la liste.
- [ ] Ouverture des `.xlsx` dans Microsoft Excel lui-même (pas installé sur la machine de test : vérifié par la structure du fichier).

## Agriculteur — mes annonces (`Views/materiel/mes_materiels.php`)
- [x] ✅ Plus de bouton jaune « Ajouter » ; ajout dans le panneau « Mettre du matériel en vente ».
- [x] ✅ JS puis PHP : prix `0` / `12,345` / vide, stock `2.5` / `10000`, mode vide, seuil `-1` / `1000` refusés ; `1 250,50` accepté.
- [x] ✅ Compteurs et bandeau rupture ; montant des commandes reçues (annulées exclues).
- [x] ✅ RM5 (même nom dans la même catégorie) et RM6 (matériel d'un autre → introuvable) toujours appliqués.

## Agriculteur — boutique et commandes (`materiel.php`, `commander.php`, `commandes.php`)
- [x] ✅ La boutique ne montre que le matériel des autres agriculteurs actifs ; matériel en rupture / en panne / en réparation grisé, sans bouton.
- [x] ✅ Achat de 4 pulvérisateurs : total en direct, stock 4 → 0, commande « Confirmée », vendeur notifié (commande + rupture).
- [x] ✅ RM12 : commande de 4 quand il en reste 3 → refusée ; prix forgé ignoré (prix relu dans la base).
- [x] ✅ RM15 : stock qui passe sous le seuil → notification « stock bas » (une seule fois) ; à 0 → « rupture » (test PHP en ligne de commande).
- [x] ✅ Réservation : champ date affiché seulement pour « Réserver » ; date vide / passée / > 90 jours refusée (JS puis PHP) ; stock baissé puis rendu à l'annulation.
- [x] ✅ RM10 / RM11 / RM13 (requêtes forgées) : son propre matériel, achat d'un matériel « réservation seulement », matériel en réparation ou à 0, quantité `1.5`, type inconnu → refusés.
- [x] ✅ Annuler deux fois, annuler la réservation d'un autre, `annuler.php` en GET → refusés.
- [ ] Deux acheteurs qui valident le dernier exemplaire **exactement au même instant** (protégé par `SELECT … FOR UPDATE`, non reproduit à la main).

## Cycle d'une réservation (`commandes.php?vue=recues`, `reservation_action.php`) — 01/12/2026
- [x] ✅ Nouvelle réservation « En attente » ; le vendeur voit Accepter / Refuser et le compteur « à accepter ».
- [x] ✅ Accepter → « Confirmée », acheteur notifié ; accepter deux fois ou « rendu » avant la date → refusé.
- [x] ✅ Rendu (date atteinte) → « Terminée », stock 0 → 1, acheteur notifié ; Refuser → « Refusée », stock 1 → 3, acheteur notifié.
- [x] ✅ L'acheteur peut annuler une réservation acceptée (date non passée) ; suppression d'une annonce avec réservation acceptée → refusée.
- [x] ✅ Réservation d'un autre vendeur, action inconnue, sans CSRF, en GET → refusé / rien ne change.
- [x] ✅ `migration_reservations.sql` sur une base existante : les réservations « en_cours » restent valides (en attente).

## Notifications (`Views/materiel/notifications.php`)
- [x] ✅ Pastille rouge sur le lien « Matériel agricole » de la navbar et sur l'onglet ; disparaît après « Tout marquer comme lu ».
- [x] ✅ Filtre par type, bouton ✓ d'une notification, « Supprimer les lues » (les non lues restent) ; marquer la notification d'un autre utilisateur → rien ne change.

## Admin dans le Front Office (utilisateur comme un agriculteur)
- [x] ✅ Mêmes 4 onglets ; « Mes annonces » avec son matériel et son stock ; publication d'une annonce depuis le site ; aucun formulaire d'ajout dans l'espace administrateur.
- [x] ✅ Ses propres annonces n'apparaissent pas dans sa boutique ; commander la sienne → refusé ; achat chez Leila → Leila notifiée.
- [x] ✅ Sami achète le chariot de l'admin → l'admin reçoit « Commande » + « Stock bas », pastille dans la navbar.

## Sécurité
- [x] ✅ Visiteur sur les pages du module → page de connexion.
- [x] ✅ Agriculteur sur les pages admin → 403.
- [x] ✅ POST sans jeton CSRF → refusé ; suppressions / annulations en GET → rien ne change.
- [x] ✅ `?tri=x;drop&sens=zz&etat[]=1&id_categorie=abc`, `quantite[]=1` → pas d'erreur affichée, valeurs ignorées (listes blanches, requêtes préparées).

## QR codes et contrats (`qr.php`, `contrat.php`, `verifier.php`)
Avant : importer `migration_qr_contrats.sql` si la base est déjà installée. `seed.sql` contient déjà 5 contrats, une annonce archivée (« Motoculteur 7 CV », Leila) et un compte archivé (Nadia).
- [x] ✅ QR code visible par un client (boutique, page de commande) et par le vendeur ; bouton « Télécharger l'image » seulement pour le vendeur et l'admin (accès direct refusé aux autres).
- [x] ✅ Achat → bouton « Contrat » pour l'acheteur, le vendeur et l'admin ; un autre utilisateur est refusé.
- [x] ✅ Réservation en attente ou refusée → pas de contrat ; acceptée → contrat ; annulée ensuite → « Contrat non valable ».
- [x] ✅ Image ou photo inclinée du QR code → « Matériel valide » / « Contrat valide » ; image sans QR code → message d'erreur.
- [x] ✅ Montant, quantité, type ou date modifiés, ligne ajoutée → « Contrat falsifié » ; code inconnu ou QR code d'un autre site → faux.
- [x] ✅ Annonce modifiée après l'impression du QR code → « informations différentes », avec les deux valeurs.
- [x] ✅ Suppression d'une annonce qui a un contrat → refusée (vendeur et admin), le contrat reste valide ; le bouton « Archiver » remplace « Supprimer ».
- [x] ✅ Suppression d'un utilisateur qui a un contrat (acheteur ou vendeur) → refusée ; « Archiver » → connexion impossible, annonces cachées, contrat toujours valide ; « Restaurer » puis « Activer » → tout revient.
- [x] ✅ Annonce archivée → absente de la boutique, commande impossible, visible avec « Afficher : Archivées » ; « Restaurer » → de retour dans la boutique.
- [ ] Scan avec une vraie caméra (testé seulement avec une vidéo simulée). La caméra demande `localhost` ou HTTPS.

## Solde et Stripe (`solde.php`, `recharge.php`, `soldes.php`)
Avant : `migration_solde.sql` importée et clé de test présente dans `stripe.php` (voir [`stripe.md`](stripe.md)).
- [x] ✅ Recharge : montant vide, décimal, < 5 ou > 10 000 € refusé (JS et PHP) ; paiement confirmé → points crédités une seule fois, même si la page de retour est rechargée ou ouverte 12 fois en même temps.
- [x] ✅ Paiement abandonné, expiré, d'un autre utilisateur, ou montant / monnaie différents → rien n'est crédité. Navigateur fermé après le paiement → crédité à la visite suivante de « Mon solde ».
- [x] ✅ Webhook : signature fausse ou ancienne → 400 ; bonne signature → crédité une fois.
- [x] ✅ Achat : acheteur débité, vendeur payé moins 5 % ; solde insuffisant ou prix modifié entre-temps → commande refusée, stock inchangé.
- [x] ✅ Réservation : points bloqués ; refusée, annulée (acheteur ou admin) → rendus ; « Rendu » → vendeur payé une seule fois.
- [x] ✅ 8 achats au même moment avec un solde pour un seul → un seul passe ; le solde n'est jamais négatif.
- [x] ✅ Anciennes commandes (avant la migration) → aucun point ne bouge.
- [x] ✅ Utilisateur avec un historique de points → suppression refusée, « Archiver » proposé.
- [x] ✅ Paiement complet sur la vraie page de test de Stripe : 20 € avec la carte de test → 60 points crédités.
