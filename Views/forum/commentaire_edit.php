<?php
// PAGE : modifier un de mes commentaires (uniquement le mien, RC3)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un commentaire - AgriTech';

$controller = new CommentaireController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) forumParam($isPost ? $_POST : $_GET, 'id');

$commentaire = $controller->getCommentaireForUser($id, $me);
if ($commentaire === null) {
    header('Location: forum.php?erreur=introuvable');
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
        $errors = $controller->validate($values['contenu'], $idPublication, $me, false);
        if (count($errors) === 0) {
            $done = $controller->updateCommentaire(new Commentaire($id, $me, $idPublication, $values['contenu']), $id, $me);
            header('Location: publication.php?id=' . $idPublication . '&' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="forum.css?v=<?= @filemtime(__DIR__ . '/forum.css') ?>">
    <script src="forum.js?v=<?= @filemtime(__DIR__ . '/forum.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container forum-main">
      <a class="forum-back" href="publication.php?id=<?= $idPublication ?>">← Retour à la publication</a>
      <div class="forum-head"><div><p class="forum-eyebrow">Forum agricole</p><h1>Modifier mon commentaire</h1></div></div>
      <section class="forum-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="commentaire_edit.php" novalidate data-forum-form="commentaire" data-mots-interdits="<?= forumBannedJson() ?>">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/commentaire_form.php'; ?>
          <div class="forum-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="publication.php?id=<?= $idPublication ?>">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
