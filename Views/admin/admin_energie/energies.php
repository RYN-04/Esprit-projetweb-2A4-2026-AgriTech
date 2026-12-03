<?php
// PAGE : sources d'énergie (admin) — liste. L'ajout et la modification ont leur propre page.

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Sources d'énergie - AgriTech";
$currentPage = 'energie';
$base = '../';
$tab = 'sources';
$pageClass = '';

$controller = new EnergieController();
$energies = $controller->listEnergies();

$message = '';
$ok = paramString($_GET, 'ok');
if ($ok === 'ajoutee')   { $message = "Source d'énergie ajoutée."; }
if ($ok === 'modifiee')  { $message = "Source d'énergie modifiée."; }
if ($ok === 'supprimee') { $message = "Source d'énergie supprimée."; }
$erreur = '';
$err = paramString($_GET, 'erreur');
if ($err === 'utilisee')    { $erreur = 'Impossible de supprimer: déjà utilisée'; }
if ($err === 'introuvable') { $erreur = "Source d'énergie introuvable."; }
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
        <div><h1>Énergie</h1><p>Les sources que vous ajoutez sont partagées avec tous les agriculteurs.</p></div>
        <a class="button" href="energie_add.php">+ Nouvelle source</a>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

      <div class="en-table-wrap">
        <table class="en-table">
          <tr><th>Source</th><th>Catégorie</th><th>Type</th><th>Propriétaire</th><th>Actions</th></tr>
          <?php foreach ($energies as $en): ?>
            <tr>
              <td><?= e($en['nom_energie']) ?></td>
              <td><?= e($en['nom_categorie']) ?></td>
              <td><?= e($en['type']) ?></td>
              <td><?= $en['id_user'] === null ? 'Partagée (admin)' : e($en['prenom_user'] . ' ' . $en['nom_user']) ?></td>
              <td>
                <div class="en-actions">
                  <a class="edit" href="energie_edit.php?id=<?= (int) $en['id_energie'] ?>">Modifier</a>
                  <form method="post" action="energie_delete.php" data-confirm="Voulez-vous vraiment supprimer la source « <?= e($en['nom_energie']) ?> » ?" data-confirm-label="Supprimer">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $en['id_energie'] ?>">
                    <button type="submit" class="delete">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($energies) === 0): ?>
            <tr><td colspan="5" class="en-empty">Aucune source d'énergie.</td></tr>
          <?php endif; ?>
        </table>
      </div>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
