<?php
// PAGE : tout le matériel agricole (admin) — liste avec catégorie et propriétaire (JOIN),
// recherche / filtres / tri, compteurs, ajout pour un agriculteur

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Matériel agricole - AgriTech';
$tab = 'materiels';

$controller = new MaterielController();
$categories = (new CategorieMaterielController())->listCategories();
// Propriétaires possibles à l'ajout : comptes actifs
$owners = array_values(array_filter((new UserController())->listUsers(), fn ($u) => $u['statut'] === 'actif'));

$values = ['id_user' => '', 'nom' => '', 'id_categorie' => '', 'etat' => '', 'date_acquisition' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $idOwner = (int) $values['id_user'];
        $owner = $idOwner > 0 ? (new UserController())->getUserById($idOwner) : null;
        $errors = $controller->validate($idOwner, $values['nom'], (int) $values['id_categorie'], $values['etat'], $values['date_acquisition']);
        if ($owner === null || $owner['statut'] !== 'actif') {
            $errors['id_user'] = 'Choisissez un propriétaire valide (compte actif).';
        }
        if (count($errors) === 0) {
            $controller->addMateriel(new Materiel(null, $idOwner, (int) $values['id_categorie'], $values['nom'], $values['etat'], $values['date_acquisition']));
            header('Location: materiels.php?ok=ajoute');
            exit;
        }
    }
}

$filters = matFilters();
[$sort, $dir] = matSort();
$materiels = $controller->listMateriels(null, $filters, $sort, $dir);
$stats = $controller->getStats(null, $filters);
$ownersFilter = $controller->listOwners();

[$message, $erreur] = matFlash(
    ['ajoute' => 'Matériel ajouté.', 'modifie' => 'Matériel modifié.', 'supprime' => 'Matériel supprimé.'],
    ['introuvable' => 'Matériel introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
$formOpen = count($errors) > 0 || $errorCsrf !== '';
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

        <main class="mat-admin">
          <div class="mat-head">
            <div>
              <p class="mat-eyebrow">Module matériel</p>
              <h1>Matériel agricole</h1>
              <p>Le matériel de tous les agriculteurs, avec sa catégorie et son propriétaire.</p>
            </div>
            <div class="mat-head-actions">
              <a class="button" href="#ajouter" data-open-add><?= matIcon('plus') ?>Ajouter</a>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="mat-stats mat-stats-4">
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('box') ?></span><div><span>Sélection</span><strong><?= $stats['total'] ?></strong></div></div>
            <a class="mat-stat <?= $stats['en_panne'] > 0 ? 'alert-panne' : '' ?>" href="?etat=<?= urlencode('En panne') ?>"><span class="mat-stat-icon"><?= matIcon('alert') ?></span><div><span>En panne</span><strong><?= $stats['en_panne'] ?></strong></div></a>
            <a class="mat-stat" href="?etat=<?= urlencode('En réparation') ?>"><span class="mat-stat-icon"><?= matIcon('tool') ?></span><div><span>En réparation</span><strong><?= $stats['en_reparation'] ?></strong></div></a>
            <a class="mat-stat" href="categories.php"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Catégories</span><strong><?= count($categories) ?></strong></div></a>
          </div>

          <div class="mat-layout">
            <details class="mat-card mat-add" id="ajouter" <?= $formOpen ? 'open data-keep-open' : 'open' ?>>
              <summary><span class="mat-add-icon"><?= matIcon('plus') ?></span>Ajouter du matériel</summary>
              <?php if (count($categories) === 0): ?>
                <p class="mat-muted">Créez d'abord une <a href="categories.php">catégorie</a>.</p>
              <?php else: ?>
                <form method="post" action="materiels.php" novalidate data-materiel-form="materiel">
                  <?= csrfField() ?>
                  <?php require __DIR__ . '/../../materiel/includes/form.php'; ?>
                  <div class="mat-buttons"><button type="submit"><?= matIcon('plus') ?>Ajouter</button></div>
                </form>
              <?php endif; ?>
            </details>

            <section class="mat-list" aria-label="Liste du matériel">
              <?php
              $action = 'materiels.php';
              require __DIR__ . '/../../materiel/includes/filters.php';
              $showOwner = true;
              $editUrl = 'materiel_edit.php';
              $deleteUrl = 'materiel_delete.php';
              $emptyText = 'Aucun matériel ne correspond.';
              $emptyAction = '<a class="button outline" href="materiels.php">Réinitialiser les filtres</a>';
              require __DIR__ . '/../../materiel/includes/table.php';
              ?>
            </section>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
