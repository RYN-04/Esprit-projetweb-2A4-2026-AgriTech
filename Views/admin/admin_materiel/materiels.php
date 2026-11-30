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
$sort = matParam($_GET, 'tri');
$dir = matParam($_GET, 'sens') === 'desc' ? 'desc' : 'asc';
$materiels = $controller->listMateriels(null, $filters, $sort, $dir);
$stats = $controller->getStats(null, $filters);
$ownersFilter = $controller->listOwners();

[$message, $erreur] = matFlash(
    ['ajoute' => 'Matériel ajouté.', 'modifie' => 'Matériel modifié.', 'supprime' => 'Matériel supprimé.'],
    ['introuvable' => 'Matériel introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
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

        <main>
          <div class="mat-head"><div><h1>Matériel agricole</h1><p>Le matériel de tous les agriculteurs, avec sa catégorie et son propriétaire.</p></div></div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="mat-stats">
            <div class="mat-stat"><span>Matériels (sélection)</span><strong><?= $stats['total'] ?></strong></div>
            <div class="mat-stat <?= $stats['en_panne'] > 0 ? 'alert-panne' : '' ?>"><span>En panne</span><strong><?= $stats['en_panne'] ?></strong></div>
            <div class="mat-stat"><span>En réparation</span><strong><?= $stats['en_reparation'] ?></strong></div>
            <div class="mat-stat"><span>Catégories</span><strong><?= count($categories) ?></strong></div>
          </div>

          <div class="mat-layout">
            <section class="mat-card">
              <h2>Ajouter du matériel</h2>
              <?php if (count($categories) === 0): ?>
                <p>Créez d'abord une <a href="categories.php">catégorie</a>.</p>
              <?php else: ?>
                <form method="post" action="materiels.php" novalidate data-materiel-form="materiel">
                  <?= csrfField() ?>
                  <?php require __DIR__ . '/../../materiel/includes/form.php'; ?>
                  <div class="mat-buttons"><button type="submit">Ajouter</button></div>
                </form>
              <?php endif; ?>
            </section>

            <div>
              <form method="get" action="materiels.php" class="mat-filters" novalidate data-materiel-form="filtre">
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
                <label>Propriétaire
                  <select name="id_user" data-searchable="Rechercher…">
                    <option value="">Tous</option>
                    <?php foreach ($ownersFilter as $o): ?>
                      <option value="<?= (int) $o['id_user'] ?>" <?= $filters['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <?php if ($sort !== ''): ?>
                  <input type="hidden" name="tri" value="<?= e($sort) ?>"><input type="hidden" name="sens" value="<?= e($dir) ?>">
                <?php endif; ?>
                <div class="mat-buttons"><button type="submit">Filtrer</button><a class="reset" href="materiels.php">Réinitialiser</a></div>
              </form>

              <div class="mat-table-wrap">
                <table class="mat-table">
                  <tr>
                    <th><?= matSortLink('Matériel', 'nom', $sort, $dir, $filters) ?></th>
                    <th><?= matSortLink('Catégorie', 'categorie', $sort, $dir, $filters) ?></th>
                    <th><?= matSortLink('État', 'etat', $sort, $dir, $filters) ?></th>
                    <th><?= matSortLink('Acquis le', 'date_acquisition', $sort, $dir, $filters) ?></th>
                    <th><?= matSortLink('Propriétaire', 'proprietaire', $sort, $dir, $filters) ?></th>
                    <th>Actions</th>
                  </tr>
                  <?php foreach ($materiels as $m): ?>
                    <tr>
                      <td><strong><?= e($m['nom']) ?></strong></td>
                      <td><?= e($m['nom_categorie']) ?></td>
                      <td><span class="mat-tag <?= matEtatClass($m['etat']) ?>"><?= e($m['etat']) ?></span></td>
                      <td><?= e(date('d/m/Y', strtotime($m['date_acquisition']))) ?></td>
                      <td><?= e($m['prenom_user'] . ' ' . $m['nom_user']) ?><br><small><?= e($m['email_user']) ?></small></td>
                      <td>
                        <div class="mat-actions">
                          <a class="edit" href="materiel_edit.php?id=<?= (int) $m['id_materiel'] ?>">Modifier</a>
                          <form method="post" action="materiel_delete.php" data-confirm="Voulez-vous vraiment supprimer « <?= e($m['nom']) ?> » (<?= e($m['prenom_user'] . ' ' . $m['nom_user']) ?>) ?" data-confirm-label="Supprimer">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id_materiel'] ?>">
                            <button type="submit" class="delete">Supprimer</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (count($materiels) === 0): ?>
                    <tr><td colspan="6" class="mat-empty">Aucun matériel ne correspond.</td></tr>
                  <?php endif; ?>
                </table>
              </div>
            </div>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
