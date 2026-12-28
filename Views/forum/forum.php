<?php
// PAGE : forum agricole (agriculteur) — liste des publications (JOIN auteur + nombre de commentaires),
// recherche / filtres / tri, et ajout d'une publication (texte + image).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Forum agricole - AgriTech';

$controller = new PublicationController();
$values = ['contenu' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['contenu'] = forumParam($_POST, 'contenu');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $file = forumFile('image');
        $errors = $controller->validate($values['contenu'], $file, $me);
        if (count($errors) === 0) {
            $controller->addPublication(new Publication(null, $me, $values['contenu']), $file);
            header('Location: forum.php?ok=ajoutee');
            exit;
        }
    }
}

$filters = [
    'q'            => forumParam($_GET, 'q'),
    'sans_reponse' => forumParam($_GET, 'sans_reponse') === '1' ? '1' : '',
    'id_user'      => forumParam($_GET, 'mes') === '1' ? $me : 0,
];
$order = forumParam($_GET, 'ordre');
$publications = $controller->listPublications($filters, $order);
$reactions = (new ReactionController())->summaryFor(array_column($publications, 'id_publication'), $me);
$retour = 'forum';

[$message, $erreur] = forumFlash(
    ['ajoutee' => 'Publication ajoutée.', 'modifiee' => 'Publication modifiée.', 'supprimee' => 'Publication supprimée.'],
    ['reaction' => "Les réactions ne sont pas encore activées : importez migration_forum_reactions.sql dans la base.", 'introuvable' => 'Publication introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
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
      <div class="forum-head">
        <div>
          <p class="forum-eyebrow">Forum agricole</p>
          <h1>Échangeons entre agriculteurs</h1>
          <p>Posez vos questions, partagez vos astuces et répondez aux autres.</p>
        </div>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <section class="forum-card">
        <h2>Nouvelle publication</h2>
        <form method="post" action="forum.php" enctype="multipart/form-data" novalidate data-forum-form="publication" data-mots-interdits="<?= forumBannedJson() ?>">
          <?= csrfField() ?>
          <?php require __DIR__ . '/includes/publication_form.php'; ?>
          <div class="forum-buttons"><button type="submit">Publier</button></div>
        </form>
      </section>

      <form method="get" action="forum.php" class="forum-filters" novalidate data-forum-form="filtre" role="search">
        <label>Rechercher
          <input type="search" name="q" maxlength="150" placeholder="Mot-clé ou auteur…" value="<?= e($filters['q']) ?>">
        </label>
        <label>Trier par
          <select name="ordre">
            <?php foreach (forumSortChoices() as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $order === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="forum-check"><input type="checkbox" name="sans_reponse" value="1" <?= $filters['sans_reponse'] === '1' ? 'checked' : '' ?>> Sans réponse</label>
        <label class="forum-check"><input type="checkbox" name="mes" value="1" <?= $filters['id_user'] !== 0 ? 'checked' : '' ?>> Mes publications</label>
        <div class="forum-buttons">
          <button type="submit">Filtrer</button>
          <a class="button outline" href="forum.php">Réinitialiser</a>
        </div>
      </form>

      <p class="forum-count"><?= count($publications) ?> publication<?= count($publications) > 1 ? 's' : '' ?></p>

      <?php if (count($publications) === 0): ?>
        <div class="forum-empty"><p>Aucune publication ne correspond. Soyez le premier à écrire !</p></div>
      <?php endif; ?>

      <?php foreach ($publications as $p): ?>
        <?php $mine = (int) $p['id_user'] === $me; ?>
        <article class="forum-post" id="pub-<?= (int) $p['id_publication'] ?>">
          <header>
            <span class="forum-avatar"><?= e(forumInitial($p['prenom'])) ?></span>
            <div>
              <strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
              <small><?= e(forumDate($p['date_pub'])) ?></small>
            </div>
            <?php if ($mine): ?>
              <?php
              $menuEditUrl = 'edit.php?id=' . (int) $p['id_publication'];
              $menuDeleteAction = 'delete.php';
              $menuId = (int) $p['id_publication'];
              $menuConfirm = 'Supprimer cette publication et ses ' . (int) $p['nb_commentaires'] . ' commentaire(s) ?';
              require __DIR__ . '/includes/menu.php';
              ?>
            <?php endif; ?>
          </header>
          <p class="forum-text"><?= nl2br(e(forumExcerpt($p['contenu']))) ?></p>
          <?php if ($p['image']): ?>
            <img class="forum-image" src="<?= e($uploadsUrl . $p['image']) ?>" alt="Image de la publication" loading="lazy">
          <?php endif; ?>
          <footer>
            <?php require __DIR__ . '/includes/post_actions.php'; ?>
          </footer>
        </article>
      <?php endforeach; ?>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
