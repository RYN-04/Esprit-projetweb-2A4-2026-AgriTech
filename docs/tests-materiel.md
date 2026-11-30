# Tests manuels — module Matériel (CategorieMateriel ⟶ Materiel)

Prérequis : `schema.sql` + `seed.sql` importés (ou `migration_materiel.sql` sur une base existante), comptes de test de `seed.sql` : admin `admin@agritech.tn`, agriculteurs A = `sami@agritech.tn` et B = `leila@agritech.tn` (voir README, « Test accounts »).
Guide pas à pas (étapes + résultats attendus) : [`guide-tests-materiel.md`](guide-tests-materiel.md).
✅ = testé sur XAMPP le 30/11/2026 (navigateur + requêtes forgées).

## Admin — catégories (`Views/admin/admin_materiel/categories.php`)
- [x] ✅ Ajouter, modifier, supprimer une catégorie (avec ou sans description).
- [x] ✅ Nom vide, 1 caractère, caractères interdits (`<i>`), description > 255 → erreur JS (formulaire non envoyé) puis erreur PHP (JS désactivé / requête forgée).
- [x] ✅ RM1 : `  TRACTEURS ` alors que « Tracteurs » existe → « Une catégorie porte déjà ce nom. »
- [x] ✅ RM2 : bouton Supprimer désactivé si la catégorie est utilisée ; POST forgé → « Impossible de supprimer cette catégorie… ».
- [x] ✅ Colonnes « Matériels » / « En panne » calculées par `LEFT JOIN` + `GROUP BY` ; le nombre ouvre la liste filtrée.

## Admin — matériel (`Views/admin/admin_materiel/materiels.php`)
- [x] ✅ Liste de tout le matériel avec catégorie et propriétaire (JOIN), compteurs total / en panne / en réparation.
- [x] ✅ Recherche, filtres catégorie / état / propriétaire, tri sur chaque colonne, Réinitialiser.
- [x] ✅ Ajouter pour un agriculteur : propriétaire vide, état hors liste (forgé), date future → erreurs JS puis PHP.
- [x] ✅ Modifier : le propriétaire est affiché mais ne peut pas changer (RM7). Supprimer avec popup de confirmation.

## Agriculteur (`Views/materiel/materiel.php`)
- [x] ✅ Ne voit que son matériel ; compteurs, alerte « en panne », pastilles par catégorie (nombre de SON matériel).
- [x] ✅ Ajouter / modifier / supprimer son matériel.
- [x] ✅ Refusés (JS puis PHP) : nom vide, 1 caractère, `<script>`, catégorie vide ou inexistante (`99999` forgé), état hors liste, date vide, `2021-02-30`, date future, date avant 1950.
- [x] ✅ RM5 : même nom (casse différente) dans la même catégorie → « …déjà un matériel portant ce nom dans cette catégorie. »

## Sécurité
- [x] ✅ Visiteur sur `Views/materiel/materiel.php` → page de connexion.
- [x] ✅ Agriculteur sur `Views/admin/admin_materiel/materiels.php` → 403.
- [x] ✅ A ouvre `edit.php?id=<matériel de B>` ou POST `edit.php` / `delete.php` avec cet id → « Matériel introuvable », rien ne change (RM6).
- [x] `id_user` ajouté dans un POST agriculteur → ignoré (propriétaire = session ; vérifié dans le code, `materiel.php` ne lit pas ce champ).
- [x] ✅ POST sans jeton CSRF (ajout / suppression) → refusé ; `categorie_delete.php?id=…` en GET → rien n'est supprimé.
- [x] ✅ `?tri=x;drop&sens=zz&etat[]=1&id_categorie=abc` → pas d'erreur, valeurs ignorées (tri en liste blanche, requêtes préparées).
