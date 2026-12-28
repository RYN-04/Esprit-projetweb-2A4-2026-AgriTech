<?php
// PAGE : une publication et ses commentaires (JOIN auteur) + ajout d'un commentaire.

require_once __DIR__ . '/includes/init.php';

$controller = new PublicationController();
$commentaires = new CommentaireController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) forumParam($isPost ? $_POST : $_GET, 'id');

$publication = $controller->getPublicationById($id);
if ($publication === null) {
    header('Location: forum.php?erreur=introuvable');
    exit;
}

$pageTitle = 'Publication de ' . $publication['prenom'] . ' - AgriTech';
$values = ['contenu' => ''];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    $values['contenu'] = forumParam($_POST, 'contenu');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $commentaires->validate($values['contenu'], $id, $me);
        if (count($errors) === 0) {
            $commentaires->addCommentaire(new Commentaire(null, $me, $id, $values['contenu']));
            header('Location: publication.php?id=' . $id . '&ok=commente');
            exit;
        }
    }
}

$liste = $commentaires->listByPublication($id);
$p = $publication; // nom attendu par includes/post_actions.php
$reactions = (new ReactionController())->summaryFor([$id], $me);
$retour = 'publication';
[$message, $erreur] = forumFlash(
    ['commente' => 'Commentaire ajouté.', 'modifie' => 'Commentaire modifié.', 'supprime' => 'Commentaire supprimé.'],
    ['reaction' => "Les réactions ne sont pas encore activées : importez migration_forum_reactions.sql dans la base.", 'introuvable' => 'Commentaire introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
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

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <article class="forum-post" id="pub-<?= $id ?>">
        <header>
          <span class="forum-avatar"><?= e(forumInitial($publication['prenom'])) ?></span>
          <div>
            <strong><?= e($publication['prenom'] . ' ' . $publication['nom']) ?></strong>
            <small><?= e(forumDate($publication['date_pub'])) ?></small>
          </div>
          <?php if ((int) $publication['id_user'] === $me): ?>
            <?php
            $menuEditUrl = 'edit.php?id=' . $id;
            $menuDeleteAction = 'delete.php';
            $menuId = $id;
            $menuConfirm = 'Supprimer cette publication et ses ' . (int) $publication['nb_commentaires'] . ' commentaire(s) ?';
            require __DIR__ . '/includes/menu.php';
            ?>
          <?php endif; ?>
        </header>
        <p class="forum-text"><?= nl2br(e($publication['contenu'])) ?></p>
        <?php if ($publication['image']): ?>
          <img class="forum-image" src="<?= e($uploadsUrl . $publication['image']) ?>" alt="Image de la publication">
        <?php endif; ?>
        <footer><?php require __DIR__ . '/includes/post_actions.php'; ?></footer>
      </article>

      <h2 class="forum-subtitle" id="commentaires"><?= count($liste) ?> commentaire<?= count($liste) > 1 ? 's' : '' ?></h2>

      <?php if (count($liste) === 0): ?>
        <div class="forum-empty"><p>Aucun commentaire pour le moment. Répondez le premier !</p></div>
      <?php endif; ?>

      <?php foreach ($liste as $c): ?>
        <div class="forum-comment">
          <span class="forum-avatar small"><?= e(forumInitial($c['prenom'])) ?></span>
          <div class="forum-comment-body">
            <strong><?= e($c['prenom'] . ' ' . $c['nom']) ?></strong>
            <small><?= e(forumDate($c['date_com'])) ?></small>
            <p><?= nl2br(e($c['contenu'])) ?></p>
          </div>
          <?php if ((int) $c['id_user'] === $me): ?>
            <?php
            $menuEditUrl = 'commentaire_edit.php?id=' . (int) $c['id_commentaire'];
            $menuDeleteAction = 'commentaire_delete.php';
            $menuId = (int) $c['id_commentaire'];
            $menuConfirm = 'Supprimer ce commentaire ?';
            require __DIR__ . '/includes/menu.php';
            ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <section class="forum-card">
        <h2>Ajouter un commentaire</h2>
        <form method="post" action="publication.php" novalidate data-forum-form="commentaire" data-mots-interdits="<?= forumBannedJson() ?>">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/commentaire_form.php'; ?>
          <div class="forum-buttons"><button type="submit">Commenter</button></div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
