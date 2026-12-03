<?php
// PAGE : traitements de tous les agriculteurs (admin) — liste (JOIN plante + agriculteur),
// recherche / filtres / tri, ajout sur n'importe quelle plante, modification, suppression.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Traitements des plantes - AgriTech';
$tab = 'traitements';

$controller = new PlanteController();
$planteChoices = $controller->listPlantes(null); // toutes les plantes, avec leur agriculteur
$owners = $controller->listOwners();
$showOwner = true;

$idFiltre = (int) plParam($_GET, 'id_plante');
$values = [
    'id_plante'       => $idFiltre > 0 ? (string) $idFiltre : '',
    'description'     => '',
    'date_traitement' => '',
    'statut'          => 'planifie',
];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = plParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateTraitement($values, null); // null = admin : toutes les plantes
        if (count($errors) === 0) {
            $controller->addTraitement(new Traitement(null, (int) $values['id_plante'], $values['description'], $values['date_traitement'], $values['statut']));
            header('Location: traitements.php?ok=ajoute');
            exit;
        }
    }
}

$filters = [
    'q'         => plParam($_GET, 'q'),
    'statut'    => plParam($_GET, 'statut'),
    'id_user'   => plParam($_GET, 'id_user'),
    'id_plante' => $idFiltre > 0 ? (string) $idFiltre : '',
];
[$sort, $dir, $order] = plSort('date-desc');
$traitements = $controller->listTraitements(null, $filters, $sort, $dir);
$stats = $controller->getStats(null);

[$message, $erreur] = plFlash(
    ['ajoute' => 'Traitement ajouté.', 'modifie' => 'Traitement modifié.', 'supprime' => 'Traitement supprimé.'],
    ['introuvable' => 'Traitement introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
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

        <main class="pl-admin">
          <div class="pl-head">
            <div>
              <p class="pl-eyebrow">Module plantes et traitements</p>
              <h1>Traitements</h1>
              <p>Suivez les traitements de toutes les plantes : ajoutez, modifiez ou supprimez.</p>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="pl-stats">
            <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('drop') ?></span><div><span>Traitements</span><strong><?= $stats['traitements'] ?></strong></div></div>
            <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('calendar') ?></span><div><span>Planifiés</span><strong><?= $stats['planifies'] ?></strong></div></div>
          </div>

          <section class="pl-card">
            <h2>Nouveau traitement</h2>
            <?php if (count($planteChoices) === 0): ?>
              <p class="pl-muted">Aucune plante : ajoutez d'abord une plante pour lui associer un traitement.</p>
            <?php else: ?>
              <form method="post" action="traitements.php<?= $idFiltre > 0 ? '?id_plante=' . $idFiltre : '' ?>" novalidate data-plante-form="traitement">
                <?= csrfField() ?>
                <?php require __DIR__ . '/../../plantes/includes/traitement_form.php'; ?>
                <div class="pl-buttons"><button type="submit">Ajouter</button></div>
              </form>
            <?php endif; ?>
          </section>

          <form method="get" action="traitements.php" class="pl-filters" novalidate data-plante-form="filtre" role="search">
            <label>Rechercher
              <input type="search" name="q" maxlength="150" placeholder="Description ou plante…" value="<?= e($filters['q']) ?>">
            </label>
            <label>Plante
              <select name="id_plante">
                <option value="">Toutes</option>
                <?php foreach ($planteChoices as $c): ?>
                  <option value="<?= (int) $c['id_plante'] ?>" <?= $filters['id_plante'] === (string) $c['id_plante'] ? 'selected' : '' ?>><?= e($c['nom'] . ' — ' . $c['prenom'] . ' ' . $c['nom_user']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Agriculteur
              <select name="id_user">
                <option value="">Tous</option>
                <?php foreach ($owners as $o): ?>
                  <option value="<?= (int) $o['id_user'] ?>" <?= $filters['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Statut
              <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach (PlanteController::STATUTS as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $filters['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Trier par
              <select name="ordre">
                <?php foreach (plTraitementSortChoices(true) as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $order === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="pl-buttons">
              <button type="submit">Filtrer</button>
              <a class="button outline" href="traitements.php">Réinitialiser</a>
            </div>
          </form>

          <p class="pl-count"><?= count($traitements) ?> traitement<?= count($traitements) > 1 ? 's' : '' ?></p>

          <?php if (count($traitements) === 0): ?>
            <div class="pl-empty"><p>Aucun traitement.</p></div>
          <?php else: ?>
            <div class="pl-table-wrap">
              <table class="pl-table">
                <thead>
                  <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Plante</th>
                    <th scope="col">Agriculteur</th>
                    <th scope="col">Description</th>
                    <th scope="col">Statut</th>
                    <th scope="col"><span class="pl-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($traitements as $t): ?>
                    <tr>
                      <td class="nowrap"><?= e(plDate($t['date_traitement'])) ?></td>
                      <td><a href="traitements.php?id_plante=<?= (int) $t['id_plante'] ?>"><?= e($t['nom_plante']) ?></a></td>
                      <td><?= e($t['prenom'] . ' ' . $t['nom_user']) ?></td>
                      <td><?= e(plExcerpt((string) $t['description'], 80)) ?></td>
                      <td><span class="pl-tag s-<?= e($t['statut']) ?>"><?= e(plStatutLabel($t['statut'])) ?></span></td>
                      <td>
                        <div class="pl-actions">
                          <a class="edit" href="traitement_edit.php?id=<?= (int) $t['id_traitement'] ?>">Modifier</a>
                          <form method="post" action="traitement_delete.php" data-confirm="Supprimer ce traitement de « <?= e($t['nom_plante']) ?> » du <?= e(plDate($t['date_traitement'])) ?> ?" data-confirm-label="Supprimer">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $t['id_traitement'] ?>">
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
