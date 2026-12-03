<?php
// PAGE : commentaires du forum (admin) — liste de tous les commentaires (double JOIN : auteur + publication),
// filtre par publication / recherche, ajout, modification, suppression (modération).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Commentaires du forum - AgriTech';
$tab = 'commentaires';

$controller = new CommentaireController();
$publicationsChoices = (new PublicationController())->listPublications([], 'recent');

$values = ['id_publication' => '', 'contenu' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = forumParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['contenu'], (int) $values['id_publication'], $me);
        if (count($errors) === 0) {
            $controller->addCommentaire(new Commentaire(null, $me, (int) $values['id_publication'], $values['contenu']));
            header('Location: commentaires.php?ok=ajoute');
            exit;
        }
    }
}

$filters = [
    'q'              => forumParam($_GET, 'q'),
    'id_publication' => forumParam($_GET, 'id_publication'),
];
$commentaires = $controller->listAll($filters);

[$message, $erreur] = forumFlash(
    ['ajoute' => 'Commentaire ajouté.', 'modifie' => 'Commentaire modifié.', 'supprime' => 'Commentaire supprimé.'],
    ['introuvable' => 'Commentaire introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <?php require __DIR__ . '/includes/assets.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="forum-admin">
          <div class="forum-head">
            <div>
              <p class="forum-eyebrow">Module forum</p>
              <h1>Commentaires</h1>
              <p>Tous les commentaires, avec la publication à laquelle ils répondent.</p>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <section class="forum-card">
            <h2>Nouveau commentaire</h2>
            <?php if (count($publicationsChoices) === 0): ?>
              <p class="forum-hint">Aucune publication : il faut d'abord en créer une.</p>
            <?php else: ?>
              <form method="post" action="commentaires.php" novalidate data-forum-form="commentaire" data-mots-interdits="<?= forumBannedJson() ?>">
                <?= csrfField() ?>
                <?php require __DIR__ . '/../../forum/includes/commentaire_form.php'; ?>
                <div class="forum-buttons"><button type="submit">Commenter</button></div>
              </form>
            <?php endif; ?>
          </section>

          <form method="get" action="commentaires.php" class="forum-filters" novalidate data-forum-form="filtre" role="search">
            <label>Rechercher
              <input type="search" name="q" maxlength="150" placeholder="Mot-clé ou auteur…" value="<?= e($filters['q']) ?>">
            </label>
            <label>Publication
              <select name="id_publication">
                <option value="">Toutes</option>
                <?php foreach ($publicationsChoices as $p): ?>
                  <option value="<?= (int) $p['id_publication'] ?>" <?= $filters['id_publication'] === (string) $p['id_publication'] ? 'selected' : '' ?>>#<?= (int) $p['id_publication'] ?> · <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e(forumExcerpt($p['contenu'], 40)) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="forum-buttons">
              <button type="submit">Filtrer</button>
              <a class="button outline" href="commentaires.php">Réinitialiser</a>
            </div>
          </form>

          <p class="forum-count"><?= count($commentaires) ?> commentaire<?= count($commentaires) > 1 ? 's' : '' ?></p>

          <?php if (count($commentaires) === 0): ?>
            <div class="forum-empty"><p>Aucun commentaire.</p></div>
          <?php else: ?>
            <div class="forum-table-wrap">
              <table class="forum-table">
                <thead>
                  <tr>
                    <th scope="col">Auteur</th>
                    <th scope="col">Commentaire</th>
                    <th scope="col">Publication</th>
                    <th scope="col">Date</th>
                    <th scope="col"><span class="forum-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($commentaires as $c): ?>
                    <tr>
                      <td><strong><?= e($c['prenom'] . ' ' . $c['nom']) ?></strong></td>
                      <td><?= e(forumExcerpt($c['contenu'], 120)) ?></td>
                      <td><a href="commentaires.php?id_publication=<?= (int) $c['id_publication'] ?>">#<?= (int) $c['id_publication'] ?></a> · <?= e(forumExcerpt($c['contenu_publication'], 50)) ?></td>
                      <td><?= e(forumDate($c['date_com'])) ?></td>
                      <td>
                        <div class="forum-actions">
                          <a class="edit" href="commentaire_edit.php?id=<?= (int) $c['id_commentaire'] ?>">Modifier</a>
                          <form method="post" action="commentaire_delete.php" data-confirm="Supprimer ce commentaire de <?= e($c['prenom'] . ' ' . $c['nom']) ?> ?" data-confirm-label="Supprimer">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id_commentaire'] ?>">
                            <button type="submit" class="delete">Supprimer</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
