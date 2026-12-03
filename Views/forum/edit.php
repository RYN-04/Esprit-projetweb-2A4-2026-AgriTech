<?php
// PAGE : modifier une de mes publications (uniquement la mienne, RF3)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une publication - AgriTech';

$controller = new PublicationController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) forumParam($isPost ? $_POST : $_GET, 'id');

// La publication d'un autre agriculteur est traitée comme introuvable
$publication = $controller->getPublicationForUser($id, $me);
if ($publication === null) {
    header('Location: forum.php?erreur=introuvable');
    exit;
}

$values = ['contenu' => $publication['contenu']];
$currentImage = $publication['image'];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    $values['contenu'] = forumParam($_POST, 'contenu');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $file = forumFile('image');
        $errors = $controller->validate($values['contenu'], $file, $me, $id);
        if (count($errors) === 0) {
            $remove = forumParam($_POST, 'supprimer_image') === '1';
            $done = $controller->updatePublication(new Publication($id, $me, $values['contenu']), $id, $me, $file, $remove);
            header('Location: forum.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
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
      <a class="forum-back" href="forum.php">← Retour au forum</a>
      <div class="forum-head"><div><p class="forum-eyebrow">Forum agricole</p><h1>Modifier ma publication</h1></div></div>
      <section class="forum-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="edit.php" enctype="multipart/form-data" novalidate data-forum-form="publication" data-mots-interdits="<?= forumBannedJson() ?>">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/publication_form.php'; ?>
          <div class="forum-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="forum.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
