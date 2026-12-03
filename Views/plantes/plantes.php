<?php
// PAGE : mes plantes (agriculteur) — compteurs, alerte « à traiter », recherche / filtres / tri,
// liste avec nombre de traitements (JOIN + GROUP BY) et ajout. Chaque agriculteur ne voit que ses propres plantes.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mes plantes - AgriTech';

$controller = new PlanteController();
$values = ['nom' => '', 'type' => '', 'description' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = plParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validatePlante($values, $me);
        if (count($errors) === 0) {
            $controller->addPlante(new Plante(null, $me, $values['nom'], $values['description'] !== '' ? $values['description'] : null, $values['type']));
            header('Location: plantes.php?ok=ajoutee');
            exit;
        }
    }
}

$filters = [
    'q'      => plParam($_GET, 'q'),
    'type'   => plParam($_GET, 'type'),
    'alerte' => plParam($_GET, 'alerte') === '1' ? '1' : '',
];
[$sort, $dir, $order] = plSort('nom-asc');
$plantes = $controller->listPlantes($me, $filters, $sort, $dir);
$stats = $controller->getStats($me);
$aTraiter = $controller->plantesATraiter($me);

[$message, $erreur] = plFlash(
    ['ajoutee' => 'Plante ajoutée.', 'modifiee' => 'Plante modifiée.', 'supprimee' => 'Plante supprimée.'],
    ['introuvable' => 'Plante introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
$hasFilter = $filters['q'] !== '' || $filters['type'] !== '' || $filters['alerte'] === '1';
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="plantes.css?v=<?= @filemtime(__DIR__ . '/plantes.css') ?>">
    <script src="plantes.js?v=<?= @filemtime(__DIR__ . '/plantes.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container pl-main">
      <div class="pl-head">
        <div>
          <p class="pl-eyebrow">Plantes et traitements</p>
          <h1>Mes plantes</h1>
          <p>Gérez vos cultures et suivez leurs traitements.</p>
        </div>
        <div class="pl-head-actions">
          <?php if ($_SESSION['role'] === 'admin'): ?>
            <a class="button outline" href="../admin/admin_plantes/plantes.php">Gérer le module</a>
          <?php endif; ?>
          <a class="button outline" href="traitements.php"><?= plIcon('calendar') ?>Tous mes traitements</a>
          <a class="button gold" href="#ajouter"><?= plIcon('plus') ?>Ajouter</a>
        </div>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <div class="pl-stats">
        <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('leaf') ?></span><div><span>Plantes</span><strong><?= $stats['plantes'] ?></strong></div></div>
        <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('drop') ?></span><div><span>Traitements</span><strong><?= $stats['traitements'] ?></strong></div></div>
        <div class="pl-stat"><span class="pl-stat-icon"><?= plIcon('calendar') ?></span><div><span>Planifiés</span><strong><?= $stats['planifies'] ?></strong></div></div>
        <div class="pl-stat <?= $stats['a_traiter'] > 0 ? 'alert-warn' : '' ?>"><span class="pl-stat-icon"><?= plIcon('alert') ?></span><div><span>À traiter</span><strong><?= $stats['a_traiter'] ?></strong></div></div>
      </div>
      <?php if (count($aTraiter) > 0 && $filters['alerte'] !== '1'): ?>
        <p class="pl-banner"><?= plIcon('alert') ?><span>Aucun traitement effectué depuis <?= PlanteController::ALERTE_JOURS ?> jours pour : <?= e(implode(', ', array_column($aTraiter, 'nom'))) ?>.</span><a href="?alerte=1">Voir</a></p>
      <?php endif; ?>

      <div class="pl-layout">
        <details class="pl-card pl-add" id="ajouter" open>
          <summary><span class="pl-add-icon"><?= plIcon('plus') ?></span>Ajouter une plante</summary>
          <form method="post" action="plantes.php" novalidate data-plante-form="plante">
            <?= csrfField() ?>
            <?php require __DIR__ . '/includes/plante_form.php'; ?>
            <div class="pl-buttons"><button type="submit"><?= plIcon('plus') ?>Ajouter</button></div>
          </form>
        </details>

        <section class="pl-list" aria-label="Liste de mes plantes">
          <form method="get" action="plantes.php" class="pl-filters" novalidate data-plante-form="filtre" role="search">
            <label>Rechercher
              <input type="search" name="q" maxlength="150" placeholder="Nom de la plante…" value="<?= e($filters['q']) ?>">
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
                <?php foreach (plSortChoices() as $value => $label): ?>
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
            <div class="pl-empty">
              <p><?= $stats['plantes'] === 0 ? "Vous n'avez encore enregistré aucune plante." : 'Aucune plante ne correspond à ces filtres.' ?></p>
              <?php if ($hasFilter): ?><a class="button outline" href="plantes.php">Réinitialiser les filtres</a><?php endif; ?>
            </div>
          <?php else: ?>
            <div class="pl-table-wrap">
              <table class="pl-table">
                <thead>
                  <tr>
                    <th scope="col">Plante</th>
                    <th scope="col">Type</th>
                    <th scope="col" class="num">Traitements</th>
                    <th scope="col">Dernier traitement</th>
                    <th scope="col"><span class="pl-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $alertIds = array_map('intval', array_column($aTraiter, 'id_plante'));
                  foreach ($plantes as $p):
                  ?>
                    <tr>
                      <td>
                        <strong><?= e($p['nom']) ?></strong>
                        <?php if ((string) $p['description'] !== ''): ?><small class="pl-sub"><?= e(plExcerpt((string) $p['description'], 70)) ?></small><?php endif; ?>
                      </td>
                      <td><span class="pl-tag type"><?= e(plTypeLabel($p['type'])) ?></span></td>
                      <td class="num"><a href="traitements.php?id_plante=<?= (int) $p['id_plante'] ?>"><?= (int) $p['nb_traitements'] ?></a></td>
                      <td>
                        <?= e(plDate($p['dernier_traitement'])) ?>
                        <?php if (in_array((int) $p['id_plante'], $alertIds, true)): ?><span class="pl-tag warn">À traiter</span><?php endif; ?>
                      </td>
                      <td>
                        <div class="pl-actions">
                          <a class="edit" href="traitements.php?id_plante=<?= (int) $p['id_plante'] ?>">Traitements</a>
                          <a class="edit" href="plante_edit.php?id=<?= (int) $p['id_plante'] ?>">Modifier</a>
                          <form method="post" action="plante_delete.php" data-confirm="Supprimer « <?= e($p['nom']) ?> » et ses <?= (int) $p['nb_traitements'] ?> traitement(s) ?" data-confirm-label="Supprimer">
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
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
