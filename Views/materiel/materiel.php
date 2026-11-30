<?php
// PAGE : mon matériel agricole (agriculteur) — compteurs, matériel par catégorie (JOIN + GROUP BY),
// recherche / filtres / tri, ajout. Chaque agriculteur ne voit que son propre matériel.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mon matériel - AgriTech';

$controller = new MaterielController();
$categories = (new CategorieMaterielController())->listCategories($me); // nb_materiels = mon matériel seulement

$values = ['nom' => '', 'id_categorie' => '', 'etat' => '', 'date_acquisition' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($me, $values['nom'], (int) $values['id_categorie'], $values['etat'], $values['date_acquisition']);
        if (count($errors) === 0) {
            $controller->addMateriel(new Materiel(null, $me, (int) $values['id_categorie'], $values['nom'], $values['etat'], $values['date_acquisition']));
            header('Location: materiel.php?ok=ajoute');
            exit;
        }
    }
}

$filters = matFilters();
$filters['id_user'] = ''; // filtre propriétaire réservé à l'admin
[$sort, $dir] = matSort();
$materiels = $controller->listMateriels($me, $filters, $sort, $dir);
$stats = $controller->getStats($me);
// Pastilles : seulement les catégories où j'ai du matériel (la liste complète reste dans le filtre)
$usedCategories = array_values(array_filter($categories, fn ($c) => (int) $c['nb_materiels'] > 0));

[$message, $erreur] = matFlash(
    ['ajoute' => 'Matériel ajouté.', 'modifie' => 'Matériel modifié.', 'supprime' => 'Matériel supprimé.'],
    ['introuvable' => 'Matériel introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
$formOpen = count($errors) > 0 || $errorCsrf !== '' || $stats['total'] === 0; // le formulaire reste ouvert s'il y a quelque chose à corriger
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="materiel.js?v=<?= @filemtime(__DIR__ . '/materiel.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main">
      <div class="mat-head">
        <div>
          <p class="mat-eyebrow">Matériel agricole</p>
          <h1>Mon matériel</h1>
          <p>Suivez votre équipement par catégorie et par état.</p>
        </div>
        <div class="mat-head-actions">
          <?php if ($_SESSION['role'] === 'admin'): ?>
            <a class="button outline" href="../admin/admin_materiel/materiels.php">Gérer le module</a>
          <?php endif; ?>
          <a class="button gold" href="#ajouter" data-open-add><?= matIcon('plus') ?>Ajouter</a>
        </div>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <div class="mat-stats">
        <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('box') ?></span><div><span>Matériels</span><strong><?= $stats['total'] ?></strong></div></div>
        <div class="mat-stat <?= $stats['en_panne'] > 0 ? 'alert-panne' : '' ?>"><span class="mat-stat-icon"><?= matIcon('alert') ?></span><div><span>En panne</span><strong><?= $stats['en_panne'] ?></strong></div></div>
        <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('tool') ?></span><div><span>En réparation</span><strong><?= $stats['en_reparation'] ?></strong></div></div>
      </div>
      <?php if ($stats['en_panne'] > 0 && $filters['etat'] !== 'En panne'): ?>
        <p class="mat-banner"><?= matIcon('alert') ?><span><?= $stats['en_panne'] ?> matériel<?= $stats['en_panne'] > 1 ? 's' : '' ?> en panne : pensez à planifier une réparation.</span><a href="?etat=<?= urlencode('En panne') ?>">Voir</a></p>
      <?php endif; ?>

      <?php if (count($usedCategories) > 0): ?>
        <nav class="mat-cats" aria-label="Mon matériel par catégorie">
          <a class="mat-cat <?= $filters['id_categorie'] === '' ? 'active' : '' ?>" href="materiel.php">Tout <b><?= $stats['total'] ?></b></a>
          <?php foreach ($usedCategories as $c): ?>
            <a class="mat-cat <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'active' : '' ?>" href="?id_categorie=<?= (int) $c['id_categorie'] ?>" title="<?= e((string) $c['description']) ?>">
              <?= e($c['nom_categorie']) ?> <b><?= (int) $c['nb_materiels'] ?></b>
            </a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <div class="mat-layout">
        <details class="mat-card mat-add" id="ajouter" <?= $formOpen ? 'open data-keep-open' : 'open' ?>>
          <summary><span class="mat-add-icon"><?= matIcon('plus') ?></span>Ajouter du matériel</summary>
          <?php if (count($categories) === 0): ?>
            <p class="mat-muted">Aucune catégorie n'est disponible pour le moment. L'administrateur doit d'abord en créer.</p>
          <?php else: ?>
            <form method="post" action="materiel.php" novalidate data-materiel-form="materiel">
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/form.php'; ?>
              <div class="mat-buttons"><button type="submit"><?= matIcon('plus') ?>Ajouter</button></div>
            </form>
          <?php endif; ?>
        </details>

        <section class="mat-list" aria-label="Liste de mon matériel">
          <?php
          $action = 'materiel.php';
          require __DIR__ . '/includes/filters.php';
          $editUrl = 'edit.php';
          $deleteUrl = 'delete.php';
          $emptyText = $stats['total'] === 0 ? "Vous n'avez encore enregistré aucun matériel." : 'Aucun matériel ne correspond à ces filtres.';
          $emptyAction = $stats['total'] === 0 ? '<a class="button" href="#ajouter" data-open-add>Ajouter mon premier matériel</a>' : '<a class="button outline" href="materiel.php">Réinitialiser les filtres</a>';
          require __DIR__ . '/includes/table.php';
          ?>
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
