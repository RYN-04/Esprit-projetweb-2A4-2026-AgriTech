<?php
// PAGE : catégories de matériel (admin) — liste avec le nombre de matériels (JOIN) + ajout

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Catégories de matériel - AgriTech';
$tab = 'categories';

$controller = new CategorieMaterielController();
$values = ['nom_categorie' => '', 'description' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['nom_categorie'], $values['description']);
        if (count($errors) === 0) {
            $description = $values['description'] === '' ? null : $values['description'];
            $controller->addCategorie(new CategorieMateriel(null, $values['nom_categorie'], $description));
            header('Location: categories.php?ok=ajoutee');
            exit;
        }
    }
}

$search = matParam($_GET, 'q');
[$sort, $dir] = matSort();
$categories = $controller->listCategories(null, $sort, $dir, $search);
$sortFilters = ['q' => $search]; // gardés par les liens de tri des en-têtes
$currentOrder = $sort !== '' ? $sort . '-' . $dir : '';

[$message, $erreur] = matFlash(
    ['ajoutee' => 'Catégorie ajoutée.', 'modifiee' => 'Catégorie modifiée.', 'supprimee' => 'Catégorie supprimée.'],
    [
        'utilisee'    => 'Impossible de supprimer cette catégorie : du matériel l\'utilise encore. Déplacez ou supprimez ce matériel d\'abord.',
        'introuvable' => 'Catégorie introuvable.',
        'csrf'        => 'Requête invalide. Rechargez la page et réessayez.',
    ]
);
$formOpen = count($errors) > 0 || $errorCsrf !== '';
$totalMateriels = array_sum(array_map(fn ($c) => (int) $c['nb_materiels'], $categories));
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
              <h1>Catégories</h1>
              <p>Les catégories classent le matériel de tous les agriculteurs. Une catégorie utilisée ne peut pas être supprimée.</p>
            </div>
            <div class="mat-head-actions">
              <a class="button" href="#ajouter" data-open-add><?= matIcon('plus') ?>Nouvelle catégorie</a>
            </div>
          </div>
          <div class="mat-toolbar">
            <?php require __DIR__ . '/includes/tabs.php'; ?>
            <?php $exportQuoi = 'categories'; require __DIR__ . '/includes/export_buttons.php'; ?>
          </div>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="mat-layout">
            <details class="mat-card mat-add" id="ajouter" <?= $formOpen ? 'open data-keep-open' : 'open' ?>>
              <summary><span class="mat-add-icon"><?= matIcon('plus') ?></span>Ajouter une catégorie</summary>
              <form method="post" action="categories.php" novalidate data-materiel-form="categorie">
                <?= csrfField() ?>
                <label>Nom
                  <input type="text" name="nom_categorie" maxlength="<?= CategorieMaterielController::NOM_MAX ?>" placeholder="ex : Tracteurs" value="<?= e($values['nom_categorie']) ?>" class="<?= matInvalid($errors, 'nom_categorie') ?>">
                  <?= matError($errors, 'nom_categorie') ?>
                </label>
                <label>Description <span class="mat-hint">(facultatif)</span>
                  <textarea name="description" maxlength="<?= CategorieMaterielController::DESCRIPTION_MAX ?>" data-counter class="<?= matInvalid($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
                  <?= matError($errors, 'description') ?>
                </label>
                <div class="mat-buttons"><button type="submit"><?= matIcon('plus') ?>Ajouter</button></div>
              </form>
            </details>

            <section class="mat-list" aria-label="Liste des catégories">
              <form method="get" action="categories.php" class="mat-filters mat-filters-compact" novalidate data-materiel-form="filtre" role="search">
                <label class="mat-filter-search">
                  <span class="mat-sr">Rechercher</span>
                  <span class="mat-input-icon"><?= matIcon('search') ?>
                    <input type="search" name="q" maxlength="150" placeholder="Rechercher une catégorie…" value="<?= e($search) ?>">
                  </span>
                </label>
                <label>Trier par
                  <select name="ordre">
                    <option value="">Par défaut</option>
                    <?php foreach (matCategorySortChoices() as $value => $label): ?>
                      <option value="<?= e($value) ?>" <?= $currentOrder === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <div class="mat-filter-buttons">
                  <button type="submit">Filtrer</button>
                  <?php if ($search !== '' || $currentOrder !== ''): ?><a class="reset" href="categories.php">Réinitialiser</a><?php endif; ?>
                </div>
              </form>

              <p class="mat-count"><?= count($categories) ?> catégorie<?= count($categories) > 1 ? 's' : '' ?> · <?= $totalMateriels ?> matériel<?= $totalMateriels > 1 ? 's' : '' ?></p>
              <?php if (count($categories) === 0): ?>
                <div class="mat-empty-state">
                  <span class="mat-empty-icon"><?= matIcon('tag') ?></span>
                  <?php if ($search !== ''): ?>
                    <p>Aucune catégorie ne correspond à « <?= e($search) ?> ».</p>
                    <a class="button outline" href="categories.php">Réinitialiser la recherche</a>
                  <?php else: ?>
                    <p>Aucune catégorie. Ajoutez-en une pour que les agriculteurs puissent enregistrer leur matériel.</p>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <div class="mat-table-wrap">
                  <table class="mat-table mat-responsive">
                    <thead>
                      <tr>
                        <th scope="col"><?= matSortLink('Catégorie', 'nom', $sort, $dir, $sortFilters) ?></th>
                        <th scope="col">Description</th>
                        <th scope="col" class="num"><?= matSortLink('Matériels', 'materiels', $sort, $dir, $sortFilters) ?></th>
                        <th scope="col" class="num"><?= matSortLink('En panne', 'panne', $sort, $dir, $sortFilters) ?></th><th scope="col"><span class="mat-sr">Actions</span></th></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($categories as $c): ?>
                        <?php $used = (int) $c['nb_materiels'] > 0; ?>
                        <tr>
                          <td class="mat-cell-title" data-label="Catégorie"><strong><?= e($c['nom_categorie']) ?></strong></td>
                          <td data-label="Description"><?= $c['description'] !== null && $c['description'] !== '' ? e($c['description']) : '<span class="mat-muted">—</span>' ?></td>
                          <td class="num" data-label="Matériels"><a class="mat-count-link" href="materiels.php?id_categorie=<?= (int) $c['id_categorie'] ?>"><?= (int) $c['nb_materiels'] ?></a></td>
                          <td class="num" data-label="En panne"><?= (int) $c['nb_en_panne'] > 0 ? '<span class="mat-tag panne">' . (int) $c['nb_en_panne'] . '</span>' : '0' ?></td>
                          <td class="mat-cell-actions">
                            <div class="mat-actions">
                              <a class="edit" title="Modifier" href="categorie_edit.php?id=<?= (int) $c['id_categorie'] ?>"><?= matIcon('edit') ?><span>Modifier</span></a>
                              <form method="post" action="categorie_delete.php" data-confirm="Voulez-vous vraiment supprimer la catégorie « <?= e($c['nom_categorie']) ?> » ?" data-confirm-label="Supprimer">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
                                <button type="submit" class="delete" <?= $used ? 'disabled title="Utilisée par ' . (int) $c['nb_materiels'] . ' matériel(s) : suppression impossible"' : '' ?>><?= matIcon('trash') ?><span>Supprimer</span></button>
                              </form>
                            </div>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </section>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
