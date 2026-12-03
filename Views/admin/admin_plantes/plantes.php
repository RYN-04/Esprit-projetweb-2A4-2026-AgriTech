<?php
// PAGE : plantes de tous les agriculteurs (admin) — compteurs, recherche / filtres / tri,
// liste (JOIN agriculteur + nombre de traitements), ajout pour un agriculteur, modification, suppression.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Gestion des plantes - AgriTech';
$tab = 'plantes';

$controller = new PlanteController();
$owners = $controller->listOwners();
$values = ['id_user' => '', 'nom' => '', 'type' => '', 'description' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = plParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $idOwner = (int) $values['id_user'];
        $errors = $controller->validatePlante($values, $idOwner);
        if (count($errors) === 0) {
            $controller->addPlante(new Plante(null, $idOwner, $values['nom'], $values['description'] !== '' ? $values['description'] : null, $values['type']));
            header('Location: plantes.php?ok=ajoutee');
            exit;
        }
    }
}

$filters = [
    'q'       => plParam($_GET, 'q'),
    'type'    => plParam($_GET, 'type'),
    'id_user' => plParam($_GET, 'id_user'),
    'alerte'  => plParam($_GET, 'alerte') === '1' ? '1' : '',
];
[$sort, $dir, $order] = plSort('nom-asc');
$plantes = $controller->listPlantes(null, $filters, $sort, $dir);
$stats = $controller->getStats(null);
$alertIds = array_map('intval', array_column($controller->plantesATraiter(null), 'id_plante'));

[$message, $erreur] = plFlash(
    ['ajoutee' => 'Plante ajoutée.', 'modifiee' => 'Plante modifiée.', 'supprimee' => 'Plante supprimée.'],
    ['introuvable' => 'Plante introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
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
              <h1>Plantes</h1>
              <p>Consultez, ajoutez, modifiez ou supprimez les plantes de tous les agriculteurs (les traitements partent avec la plante).</p>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="pl-stats">
            <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('leaf') ?></span><div><span>Plantes</span><strong><?= $stats['plantes'] ?></strong></div></div>
            <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('drop') ?></span><div><span>Traitements</span><strong><?= $stats['traitements'] ?></strong></div></div>
            <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('calendar') ?></span><div><span>Planifiés</span><strong><?= $stats['planifies'] ?></strong></div></div>
            <div class="pl-stat <?= $stats['a_traiter'] > 0 ? 'alert-warn' : '' ?>"><span class="pl-stat-icon"><?= plIcon('alert') ?></span><div><span>À traiter</span><strong><?= $stats['a_traiter'] ?></strong></div></div>
          </div>

          <section class="pl-card">
            <h2>Nouvelle plante</h2>
            <?php if (count($owners) === 0): ?>
              <p class="pl-muted">Aucun agriculteur actif : créez d'abord un compte agriculteur.</p>
            <?php else: ?>
              <form method="post" action="plantes.php" novalidate data-plante-form="plante">
                <?= csrfField() ?>
                <?php require __DIR__ . '/../../plantes/includes/plante_form.php'; ?>
                <div class="pl-buttons"><button type="submit">Ajouter</button></div>
              </form>
            <?php endif; ?>
          </section>

          <form method="get" action="plantes.php" class="pl-filters" novalidate data-plante-form="filtre" role="search">
            <label>Rechercher
              <input type="search" name="q" maxlength="150" placeholder="Plante ou agriculteur…" value="<?= e($filters['q']) ?>">
            </label>
            <label>Agriculteur
              <select name="id_user">
                <option value="">Tous</option>
                <?php foreach ($owners as $o): ?>
                  <option value="<?= (int) $o['id_user'] ?>" <?= $filters['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Type
              <select name="type">
                <option value="">Tous les types</option>
                <?php foreach (PlanteController::TYPES as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $filters['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Trier par
              <select name="ordre">
                <?php foreach (plSortChoices(true) as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $order === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="pl-check"><input type="checkbox" name="alerte" value="1" <?= $filters['alerte'] === '1' ? 'checked' : '' ?>> À traiter</label>
            <div class="pl-buttons">
              <button type="submit">Filtrer</button>
              <a class="button outline" href="plantes.php">Réinitialiser</a>
            </div>
          </form>

          <p class="pl-count"><?= count($plantes) ?> plante<?= count($plantes) > 1 ? 's' : '' ?></p>

          <?php if (count($plantes) === 0): ?>
            <div class="pl-empty"><p>Aucune plante.</p></div>
          <?php else: ?>
            <div class="pl-table-wrap">
              <table class="pl-table">
                <thead>
                  <tr>
                    <th scope="col">Plante</th>
                    <th scope="col">Agriculteur</th>
                    <th scope="col">Type</th>
                    <th scope="col" class="num">Traitements</th>
                    <th scope="col">Dernier traitement</th>
                    <th scope="col"><span class="pl-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($plantes as $p): ?>
                    <tr>
                      <td>
                        <strong><?= e($p['nom']) ?></strong>
                        <?php if ((string) $p['description'] !== ''): ?><small class="pl-sub"><?= e(plExcerpt((string) $p['description'], 70)) ?></small><?php endif; ?>
                      </td>
                      <td><?= e($p['prenom'] . ' ' . $p['nom_user']) ?></td>
                      <td><span class="pl-tag"><?= e(plTypeLabel($p['type'])) ?></span></td>
                      <td class="num"><a href="traitements.php?id_plante=<?= (int) $p['id_plante'] ?>"><?= (int) $p['nb_traitements'] ?></a></td>
                      <td>
                        <?= e(plDate($p['dernier_traitement'])) ?>
                        <?php if (in_array((int) $p['id_plante'], $alertIds, true)): ?><span class="pl-tag warn">À traiter</span><?php endif; ?>
                      </td>
                      <td>
                        <div class="pl-actions">
                          <a class="edit" href="plante_edit.php?id=<?= (int) $p['id_plante'] ?>">Modifier</a>
                          <form method="post" action="plante_delete.php" data-confirm="Supprimer « <?= e($p['nom']) ?> » de <?= e($p['prenom'] . ' ' . $p['nom_user']) ?> et ses <?= (int) $p['nb_traitements'] ?> traitement(s) ?" data-confirm-label="Supprimer">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id_plante'] ?>">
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
