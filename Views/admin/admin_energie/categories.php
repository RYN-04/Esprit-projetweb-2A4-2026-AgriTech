<?php
// PAGE : catégories d'énergie (admin) — liste. L'ajout et la modification ont leur propre page.

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Catégories d'énergie - AgriTech";
$currentPage = 'energie';
$base = '../';
$tab = 'categories';
$pageClass = '';

$controller = new EnergieController();
$categories = $controller->listCategories();

$message = '';
$ok = paramString($_GET, 'ok');
if ($ok === 'ajoutee')   { $message = 'Catégorie ajoutée.'; }
if ($ok === 'modifiee')  { $message = 'Catégorie modifiée.'; }
if ($ok === 'supprimee') { $message = 'Catégorie supprimée.'; }
$erreur = '';
$err = paramString($_GET, 'erreur');
if ($err === 'utilisee')    { $erreur = 'Impossible de supprimer: des sources utilisent cette catégorie.'; }
if ($err === 'introuvable') { $erreur = 'Catégorie introuvable.'; }
if ($err === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../../energie/energie.css?v=<?= @filemtime(__DIR__ . '/../../energie/energie.css') ?>">
    <script src="../../energie/energie.js?v=<?= @filemtime(__DIR__ . '/../../energie/energie.js') ?>" defer></script>
  </head>
  <body>
    <?php require __DIR__ . '/includes/page_start.php'; ?>

      <div class="en-head">
        <div><h1>Énergie</h1><p>Les agriculteurs peuvent aussi ajouter une catégorie eux-mêmes avec le choix « Autres ».</p></div>
        <a class="button" href="categorie_add.php">+ Nouvelle catégorie</a>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

      <div class="en-table-wrap">
        <table class="en-table">
          <tr><th>Catégorie</th><th class="num">Sources</th><th>Actions</th></tr>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td><?= e($c['nom_categorie']) ?></td>
              <td class="num"><?= (int) $c['nb_energies'] ?></td>
              <td>
                <div class="en-actions">
                  <a class="edit" href="categorie_edit.php?id=<?= (int) $c['id_categorie'] ?>">Modifier</a>
                  <form method="post" action="categorie_delete.php" data-confirm="Voulez-vous vraiment supprimer la catégorie « <?= e($c['nom_categorie']) ?> » ?" data-confirm-label="Supprimer">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
                    <button type="submit" class="delete">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($categories) === 0): ?>
            <tr><td colspan="3" class="en-empty">Aucune catégorie.</td></tr>
          <?php endif; ?>
        </table>
      </div>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
