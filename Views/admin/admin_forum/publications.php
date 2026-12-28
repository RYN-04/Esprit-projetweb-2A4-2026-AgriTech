<?php
// PAGE : publications du forum (admin) — liste de toutes les publications (JOIN auteur + nombre de commentaires),
// recherche / filtre / tri, ajout, modification, suppression (modération).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Publications du forum - AgriTech';
$tab = 'publications';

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
            header('Location: publications.php?ok=ajoutee');
            exit;
        }
    }
}

$filters = [
    'q'            => forumParam($_GET, 'q'),
    'sans_reponse' => forumParam($_GET, 'sans_reponse') === '1' ? '1' : '',
];
$order = forumParam($_GET, 'ordre');
$publications = $controller->listPublications($filters, $order);
$stats = $controller->getStats();
$reactions = (new ReactionController())->summaryFor(array_column($publications, 'id_publication'), $me);

[$message, $erreur] = forumFlash(
    ['ajoutee' => 'Publication ajoutée.', 'modifiee' => 'Publication modifiée.', 'supprimee' => 'Publication supprimée.'],
    ['introuvable' => 'Publication introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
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
              <h1>Publications</h1>
              <p>Modérez les publications des agriculteurs : modifier ou supprimer (les commentaires et l'image partent avec).</p>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="forum-stats">
            <div class="forum-stat"><span>Publications</span><strong><?= $stats['total'] ?></strong></div>
            <div class="forum-stat"><span>Sans réponse</span><strong><?= $stats['sans_reponse'] ?></strong></div>
          </div>

          <section class="forum-card">
            <h2>Nouvelle publication</h2>
            <form method="post" action="publications.php" enctype="multipart/form-data" novalidate data-forum-form="publication" data-mots-interdits="<?= forumBannedJson() ?>">
              <?= csrfField() ?>
              <?php require __DIR__ . '/../../forum/includes/publication_form.php'; ?>
              <div class="forum-buttons"><button type="submit">Publier</button></div>
            </form>
          </section>

          <form method="get" action="publications.php" class="forum-filters" novalidate data-forum-form="filtre" role="search">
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
            <div class="forum-buttons">
              <button type="submit">Filtrer</button>
              <a class="button outline" href="publications.php">Réinitialiser</a>
            </div>
          </form>

          <p class="forum-count"><?= count($publications) ?> publication<?= count($publications) > 1 ? 's' : '' ?></p>

          <?php if (count($publications) === 0): ?>
            <div class="forum-empty"><p>Aucune publication.</p></div>
          <?php else: ?>
            <div class="forum-table-wrap">
              <table class="forum-table">
                <thead>
                  <tr>
                    <th scope="col">Auteur</th>
                    <th scope="col">Publication</th>
                    <th scope="col">Image</th>
                    <th scope="col" class="num">Réactions</th>
                    <th scope="col" class="num">Commentaires</th>
                    <th scope="col">Date</th>
                    <th scope="col"><span class="forum-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($publications as $p): ?>
                    <tr>
                      <td><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                      <td><?= e(forumExcerpt($p['contenu'], 120)) ?></td>
                      <td><?= $p['image'] ? '<img class="forum-thumb" src="' . e($uploadsUrl . $p['image']) . '" alt="">' : '<span class="forum-hint">—</span>' ?></td>
                      <td class="num"><?= (int) ($reactions[(int) $p['id_publication']]['total'] ?? 0) ?></td>
                      <td class="num">
                        <?php if ((int) $p['nb_commentaires'] > 0): ?>
                          <a href="commentaires.php?id_publication=<?= (int) $p['id_publication'] ?>"><?= (int) $p['nb_commentaires'] ?></a>
                        <?php else: ?>
                          <span class="forum-tag">Sans réponse</span>
                        <?php endif; ?>
                      </td>
                      <td><?= e(forumDate($p['date_pub'])) ?></td>
                      <td>
                        <div class="forum-actions">
                          <a class="edit" href="publication_edit.php?id=<?= (int) $p['id_publication'] ?>">Modifier</a>
                          <form method="post" action="publication_delete.php" data-confirm="Supprimer cette publication de <?= e($p['prenom'] . ' ' . $p['nom']) ?> et ses <?= (int) $p['nb_commentaires'] ?> commentaire(s) ?" data-confirm-label="Supprimer">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id_publication'] ?>">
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
