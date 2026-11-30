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
$sort = matParam($_GET, 'tri');
$dir = matParam($_GET, 'sens') === 'desc' ? 'desc' : 'asc';
$materiels = $controller->listMateriels($me, $filters, $sort, $dir);
$stats = $controller->getStats($me);

[$message, $erreur] = matFlash(
    ['ajoute' => 'Matériel ajouté.', 'modifie' => 'Matériel modifié.', 'supprime' => 'Matériel supprimé.'],
    ['introuvable' => 'Matériel introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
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
        <div><h1>Mon matériel agricole</h1><p>Suivez votre équipement par catégorie et par état.</p></div>
        <?php if ($_SESSION['role'] === 'admin'): ?>
          <a class="button outline" href="../admin/admin_materiel/materiels.php">Gérer le module (admin)</a>
        <?php endif; ?>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <div class="mat-stats">
        <div class="mat-stat"><span>Mon matériel</span><strong><?= $stats['total'] ?></strong></div>
        <div class="mat-stat <?= $stats['en_panne'] > 0 ? 'alert-panne' : '' ?>"><span>En panne</span><strong><?= $stats['en_panne'] ?></strong></div>
        <div class="mat-stat"><span>En réparation</span><strong><?= $stats['en_reparation'] ?></strong></div>
      </div>
      <?php if ($stats['en_panne'] > 0): ?>
        <p class="alert error"><?= $stats['en_panne'] ?> matériel(s) en panne : pensez à planifier une réparation.</p>
      <?php endif; ?>

      <?php if (count($categories) > 0): ?>
        <nav class="mat-cats" aria-label="Mon matériel par catégorie">
          <?php foreach ($categories as $c): ?>
            <a class="mat-cat <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'active' : '' ?>" href="?id_categorie=<?= (int) $c['id_categorie'] ?>" title="<?= e((string) $c['description']) ?>">
              <?= e($c['nom_categorie']) ?> <b><?= (int) $c['nb_materiels'] ?></b>
            </a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <div class="mat-layout">
        <section class="mat-card">
          <h2>Ajouter du matériel</h2>
          <?php if (count($categories) === 0): ?>
            <p>Aucune catégorie n'est disponible pour le moment. L'administrateur doit d'abord en créer.</p>
          <?php else: ?>
            <form method="post" action="materiel.php" novalidate data-materiel-form="materiel">
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/form.php'; ?>
              <div class="mat-buttons"><button type="submit">Ajouter</button></div>
            </form>
          <?php endif; ?>
        </section>

        <div>
          <form method="get" action="materiel.php" class="mat-filters" novalidate data-materiel-form="filtre">
            <label>Recherche
              <input type="search" name="q" maxlength="150" placeholder="Nom du matériel" value="<?= e($filters['q']) ?>">
            </label>
            <label>Catégorie
              <select name="id_categorie" data-searchable="Rechercher…">
                <option value="">Toutes</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int) $c['id_categorie'] ?>" <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>État
              <select name="etat">
                <option value="">Tous</option>
                <?php foreach (MaterielController::ETATS as $etat): ?>
                  <option value="<?= e($etat) ?>" <?= $filters['etat'] === $etat ? 'selected' : '' ?>><?= e($etat) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <?php if ($sort !== ''): ?>
              <input type="hidden" name="tri" value="<?= e($sort) ?>"><input type="hidden" name="sens" value="<?= e($dir) ?>">
            <?php endif; ?>
            <div class="mat-buttons"><button type="submit">Filtrer</button><a class="reset" href="materiel.php">Réinitialiser</a></div>
          </form>

          <div class="mat-table-wrap">
            <table class="mat-table">
              <tr>
                <th><?= matSortLink('Matériel', 'nom', $sort, $dir, $filters) ?></th>
                <th><?= matSortLink('Catégorie', 'categorie', $sort, $dir, $filters) ?></th>
                <th><?= matSortLink('État', 'etat', $sort, $dir, $filters) ?></th>
                <th><?= matSortLink('Acquis le', 'date_acquisition', $sort, $dir, $filters) ?></th>
                <th>Actions</th>
              </tr>
              <?php foreach ($materiels as $m): ?>
                <tr>
                  <td><strong><?= e($m['nom']) ?></strong></td>
                  <td><?= e($m['nom_categorie']) ?></td>
                  <td><span class="mat-tag <?= matEtatClass($m['etat']) ?>"><?= e($m['etat']) ?></span></td>
                  <td><?= e(date('d/m/Y', strtotime($m['date_acquisition']))) ?></td>
                  <td>
                    <div class="mat-actions">
                      <a class="edit" href="edit.php?id=<?= (int) $m['id_materiel'] ?>">Modifier</a>
                      <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer « <?= e($m['nom']) ?> » ?" data-confirm-label="Supprimer">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $m['id_materiel'] ?>">
                        <button type="submit" class="delete">Supprimer</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($materiels) === 0): ?>
                <tr><td colspan="5" class="mat-empty"><?= $stats['total'] === 0 ? "Vous n'avez encore enregistré aucun matériel." : 'Aucun matériel ne correspond à ces filtres.' ?></td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
