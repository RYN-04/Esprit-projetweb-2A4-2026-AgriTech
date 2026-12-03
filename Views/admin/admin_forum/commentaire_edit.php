<?php
// PAGE : modifier un commentaire (admin : modération de n'importe quel commentaire)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un commentaire - AgriTech';
$tab = 'commentaires';

$controller = new CommentaireController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) forumParam($isPost ? $_POST : $_GET, 'id');

$commentaire = $controller->getCommentaireById($id);
if ($commentaire === null) {
    header('Location: commentaires.php?erreur=introuvable');
    exit;
}
$idPublication = (int) $commentaire['id_publication'];

$values = ['contenu' => $commentaire['contenu']];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    $values['contenu'] = forumParam($_POST, 'contenu');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['contenu'], $idPublication, null, false);
        if (count($errors) === 0) {
            // null = admin ; l'auteur et la publication du commentaire ne changent pas
            $done = $controller->updateCommentaire(new Commentaire($id, (int) $commentaire['id_user'], $idPublication, $values['contenu']), $id, null);
            header('Location: commentaires.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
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
          <a class="forum-back" href="commentaires.php">← Retour aux commentaires</a>
          <div class="forum-head"><div><p class="forum-eyebrow">Module forum</p><h1>Modifier le commentaire</h1></div></div>
          <section class="forum-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="commentaire_edit.php" novalidate data-forum-form="commentaire" data-mots-interdits="<?= forumBannedJson() ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/../../forum/includes/commentaire_form.php'; ?>
              <div class="forum-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="commentaires.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
