<?php
// PAGE : modifier une publication (admin : modération de n'importe quelle publication)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une publication - AgriTech';
$tab = 'publications';

$controller = new PublicationController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) forumParam($isPost ? $_POST : $_GET, 'id');

$publication = $controller->getPublicationById($id);
if ($publication === null) {
    header('Location: publications.php?erreur=introuvable');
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
        $errors = $controller->validate($values['contenu'], $file, null, $id);
        if (count($errors) === 0) {
            $remove = forumParam($_POST, 'supprimer_image') === '1';
            // null = admin : l'auteur de la publication ne change pas
            $done = $controller->updatePublication(new Publication($id, (int) $publication['id_user'], $values['contenu']), $id, null, $file, $remove);
            header('Location: publications.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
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
          <a class="forum-back" href="publications.php">← Retour aux publications</a>
          <div class="forum-head"><div><p class="forum-eyebrow">Module forum</p><h1>Modifier la publication de <?= e($publication['prenom'] . ' ' . $publication['nom']) ?></h1></div></div>
          <section class="forum-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="publication_edit.php" enctype="multipart/form-data" novalidate data-forum-form="publication" data-mots-interdits="<?= forumBannedJson() ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/../../forum/includes/publication_form.php'; ?>
              <div class="forum-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="publications.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
