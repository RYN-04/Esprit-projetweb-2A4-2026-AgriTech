# Module Forum — règles métiers et tests

Deux entités liées par une jointure : `Publication` (1) ⟶ (N) `Commentaire`.
En plus : `Reaction` (une réaction par utilisateur et par publication) et le partage d'une publication.

| | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| Publications | `Views/forum/forum.php` (liste + ajout), `edit.php`, `delete.php` | `Views/admin/admin_forum/publications.php`, `publication_edit.php`, `publication_delete.php` |
| Commentaires | `Views/forum/publication.php` (liste + ajout), `commentaire_edit.php`, `commentaire_delete.php` | `Views/admin/admin_forum/commentaires.php`, `commentaire_edit.php`, `commentaire_delete.php` |

Classes : `Models/Publication.php`, `Models/Commentaire.php`, `Controllers/PublicationController.php`, `Controllers/CommentaireController.php`.
JOIN : `Publication JOIN User LEFT JOIN Commentaire` (auteur + nombre de commentaires), `Commentaire JOIN User JOIN Publication` (admin).
Validation JavaScript : `Views/forum/forum.js` (mêmes règles que les Controllers).

## Réactions et partage
- Réactions : 👍 J'aime, ❤️ J'adore, 😂 Haha, 😮 Wouah, 😢 Triste. Page `Views/forum/reaction.php` (POST + CSRF), classe `Models/Reaction.php`, `Controllers/ReactionController.php`, table `Reaction` (`migration_forum_reactions.sql` pour une base déjà installée).
- Chaque publication affiche : le résumé des réactions (emojis + total), le nombre de commentaires, les boutons de réaction, « Commenter » et « Partager » (`Views/forum/includes/post_actions.php`).
- Partager : Facebook, WhatsApp, e-mail, « Copier le lien » (adresse de `publication.php?id=…`). Les liens Facebook / WhatsApp ne fonctionnent pour les autres personnes que si le site est accessible depuis Internet (pas en `localhost`).
- Back office : colonne « Réactions » dans la liste des publications.

## Règles métiers

**Simples**
- RF1 — contenu d'une publication obligatoire, 10 à 2000 caractères.
- RF2 — image facultative : JPG / PNG / WEBP, 2 Mo max, type MIME réel (`finfo`), fichier renommé.
- RF3 — seul l'auteur modifie / supprime sa publication ; l'admin modère tout.
- RC1 — commentaire obligatoire, 2 à 500 caractères.
- RC2 — la publication commentée doit exister.
- RC3 — seul l'auteur modifie / supprime son commentaire ; l'admin modère tout.

**Avancées**
- RF4 — anti-spam : 5 publications maximum par heure et par utilisateur.
- RF5 — anti-doublon : le même texte ne peut pas être publié deux fois par le même utilisateur.
- RF6 / RC5 — filtre de mots interdits (liste unique dans `PublicationController::MOTS_INTERDITS`, transmise au JavaScript).
- RC4 — anti-spam : 10 commentaires maximum par 10 minutes.
- RF7 — supprimer une publication supprime ses commentaires (FK `ON DELETE CASCADE`) et son fichier image ; le message de confirmation indique le nombre de commentaires perdus.
- RR1 — le type de réaction doit être dans la liste (👍 ❤️ 😂 😮 😢).
- RR2 — la publication réagie doit exister.
- RR3 — une seule réaction par utilisateur et par publication : un autre type remplace l'ancien, le même type une 2e fois retire la réaction. Supprimer la publication supprime ses réactions (FK `ON DELETE CASCADE`).
- RF8 — filtre « Sans réponse » et tri « Plus commentées » pour repérer les questions sans réponse.

## Tests à faire (XAMPP)
1. Agriculteur : publier avec texte < 10 caractères → erreur JS ; désactiver JS → erreur PHP identique.
2. Publier une image `.php` renommée en `.jpg` → refusée (MIME réel). Image > 2 Mo → refusée.
3. Publier 6 fois en moins d'une heure → la 6e est refusée (RF4). Republier le même texte → refusé (RF5).
4. Écrire « idiot » dans un texte ou un commentaire → refusé.
5. Commenter, modifier, supprimer son commentaire ; essayer `commentaire_edit.php?id=` d'un autre utilisateur → « introuvable ».
6. Supprimer une publication avec commentaires et image → commentaires et fichier disparaissent.
7. Admin : modifier / supprimer n'importe quelle publication ou commentaire ; ajouter un commentaire en choisissant la publication ; un agriculteur qui ouvre `Views/admin/admin_forum/*` est redirigé vers la page 403.
8. Réagir 👍 puis ❤️ sur la même publication → une seule réaction (❤️) ; recliquer ❤️ → réaction retirée ; le total et le résumé se mettent à jour.
9. « Partager » → « Copier le lien » colle bien `…/Views/forum/publication.php?id=…` ; un clic en dehors ferme le menu.
10. POST sans jeton CSRF (formulaire forgé) → refusé.
