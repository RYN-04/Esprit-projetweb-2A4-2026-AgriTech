# Module Plantes et traitements — règles métiers et tests

Entités liées par une jointure : `Plante` (1) ⟶ (N) `Traitement` (`Traitement.id_plante`). Une plante appartient à un agriculteur (`Plante.id_user`).
Toutes les règles sont dans `Controllers/PlanteController.php` (méthodes `validatePlante`, `validateTraitement`, et contrôle du propriétaire dans `getPlanteById` / `getTraitementById`).
Les contrôles de saisie sont doublés côté navigateur par `Views/plantes/plantes.js` (même règles, mêmes messages).

## Règles

| Code | Règle |
|---|---|
| RP1 | Nom de plante de 2 à 150 caractères, unique parmi les plantes d'un même agriculteur |
| RP2 | Type dans la liste (légume, fruit, céréale, aromatique, autre) ; description facultative, 500 caractères maximum |
| RP3 | Une plante (et ses traitements) n'est accessible qu'à son propriétaire ; le propriétaire vient de la session, jamais d'un formulaire ; l'admin gère tout |
| RP4 | Traitement : description de 3 à 500 caractères, statut dans la liste (planifié, effectué, annulé), date valide |
| RP5 | Un traitement « planifié » n'est pas dans le passé ; un traitement « effectué » n'est pas dans le futur |
| RP6 | Au moins 7 jours entre deux traitements d'une même plante (les traitements annulés ne comptent pas) |
| RP7 | Un traitement « effectué » ne peut pas redevenir « planifié » |
| RP8 | Alerte : plante sans traitement effectué depuis 30 jours (ou jamais traitée) — bandeau, compteur « À traiter » et filtre |
| RP9 | Supprimer une plante supprime ses traitements (`ON DELETE CASCADE`) |

## Accès

- Front office (`Views/plantes/`) : utilisateur connecté, ses propres données uniquement.
- Back office (`Views/admin/admin_plantes/`) : administrateur uniquement (`requireRole('admin')`) — CRUD des deux entités pour tous les agriculteurs.
- Suppressions en POST + jeton CSRF, avec confirmation (`data-confirm`).

## Tests à faire (comptes de `schema.sql`)

1. Connexion `sami@agritech.tn` : `Views/plantes/plantes.php` montre 3 plantes (Tomates cerises, Oliviers, Blé dur), l'alerte « À traiter » pour Oliviers et Blé dur.
2. Ajouter une plante « Tomates cerises » (doublon) → refusé (RP1) ; nom d'1 caractère → refusé en JS et en PHP.
3. Ajouter un traitement « planifié » avec une date passée → refusé (RP5) ; « effectué » avec une date future → refusé (RP5).
4. Ajouter un traitement à moins de 7 jours d'un autre sur la même plante → refusé par PHP (RP6).
5. Modifier un traitement « effectué » en « planifié » → refusé (RP7).
6. Ouvrir `plante_edit.php?id=<plante de Leila>` en étant Sami → « Plante introuvable » (RP3). Même chose pour `traitement_edit.php`.
7. Supprimer une plante avec traitements → ses traitements disparaissent (RP9).
8. Connexion `admin@agritech.tn` : `Views/admin/admin_plantes/plantes.php` et `traitements.php` — ajouter pour un agriculteur, modifier, supprimer ; un agriculteur est redirigé vers la page 403.
9. Formulaires : tester avec JavaScript désactivé (les erreurs PHP s'affichent sous les champs, les valeurs saisies sont conservées).
