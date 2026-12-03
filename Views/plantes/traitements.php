<?php
// PAGE : mes traitements (agriculteur) — liste avec la plante (JOIN), recherche / filtres / tri, ajout.
// ?id_plante=N : traitements d'une seule plante. Chaque agriculteur ne voit que les traitements de ses plantes.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mes traitements - AgriTech';

$controller = new PlanteController();
$planteChoices = $controller->listPlantes($me); // mes plantes (liste déroulante + filtre)

// Plante demandée dans l'URL : doit être la mienne (RP3), sinon introuvable
$idFiltre = (int) plParam($_GET, 'id_plante');
$planteFiltre = null;
if ($idFiltre > 0) {
    $planteFiltre = $controller->getPlanteById($idFiltre, $me);
    if ($planteFiltre === null) {
        header('Location: plantes.php?erreur=introuvable');
        exit;
    }
}

$values = [
    'id_plante'       => $planteFiltre !== null ? (string) $idFiltre : '',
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
        $errors = $controller->validateTraitement($values, $me);
        if (count($errors) === 0) {
            $controller->addTraitement(new Traitement(null, (int) $values['id_plante'], $values['description'], $values['date_traitement'], $values['statut']));
            header('Location: traitements.php?' . ($idFiltre > 0 ? 'id_plante=' . $idFiltre . '&' : '') . 'ok=ajoute');
            exit;
        }
    }
}

$filters = [
    'q'         => plParam($_GET, 'q'),
    'statut'    => plParam($_GET, 'statut'),
    'id_plante' => $idFiltre > 0 ? (string) $idFiltre : '',
];
[$sort, $dir, $order] = plSort('date-desc');
$traitements = $controller->listTraitements($me, $filters, $sort, $dir);
$stats = $controller->getStats($me);

[$message, $erreur] = plFlash(
    ['ajoute' => 'Traitement ajouté.', 'modifie' => 'Traitement modifié.', 'supprime' => 'Traitement supprimé.'],
    ['introuvable' => 'Traitement introuvable.', 'csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
$hasFilter = $filters['q'] !== '' || $filters['statut'] !== '';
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
      <a class="pl-back" href="plantes.php"><?= plIcon('back') ?>Retour à mes plantes</a>
      <div class="pl-head">
        <div>
          <p class="pl-eyebrow">Plantes et traitements</p>
          <h1><?= $planteFiltre !== null ? 'Traitements : ' . e($planteFiltre['nom']) : 'Mes traitements' ?></h1>
          <p>Planifiez et suivez les traitements de vos cultures.</p>
        </div>
        <?php if ($planteFiltre !== null): ?>
          <div class="pl-head-actions"><a class="button outline" href="traitements.php">Tous mes traitements</a></div>
        <?php endif; ?>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <div class="pl-layout">
        <details class="pl-card pl-add" id="ajouter" open>
          <summary><span class="pl-add-icon"><?= plIcon('plus') ?></span>Ajouter un traitement</summary>
          <?php if (count($planteChoices) === 0): ?>
            <p class="pl-muted">Ajoutez d'abord une plante pour pouvoir lui associer un traitement.</p>
            <a class="button" href="plantes.php#ajouter">Ajouter une plante</a>
          <?php else: ?>
            <form method="post" action="traitements.php<?= $idFiltre > 0 ? '?id_plante=' . $idFiltre : '' ?>" novalidate data-plante-form="traitement">
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/traitement_form.php'; ?>
              <div class="pl-buttons"><button type="submit"><?= plIcon('plus') ?>Ajouter</button></div>
            </form>
          <?php endif; ?>
        </details>

        <section class="pl-list" aria-label="Liste de mes traitements">
          <form method="get" action="traitements.php" class="pl-filters" novalidate data-plante-form="filtre" role="search">
            <?php if ($idFiltre > 0): ?><input type="hidden" name="id_plante" value="<?= $idFiltre ?>"><?php endif; ?>
            <label>Rechercher
              <input type="search" name="q" maxlength="150" placeholder="Description ou plante…" value="<?= e($filters['q']) ?>">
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
                <?php foreach (plTraitementSortChoices() as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $order === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="pl-buttons">
              <button type="submit">Filtrer</button>
              <a class="button outline" href="traitements.php<?= $idFiltre > 0 ? '?id_plante=' . $idFiltre : '' ?>">Réinitialiser</a>
            </div>
          </form>

          <p class="pl-count"><?= count($traitements) ?> traitement<?= count($traitements) > 1 ? 's' : '' ?></p>

          <?php if (count($traitements) === 0): ?>
            <div class="pl-empty">
              <p><?= $hasFilter ? 'Aucun traitement ne correspond à ces filtres.' : "Aucun traitement enregistré pour l'instant." ?></p>
            </div>
          <?php else: ?>
            <div class="pl-table-wrap">
              <table class="pl-table">
                <thead>
                  <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Plante</th>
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
                      <td><?= e(plExcerpt((string) $t['description'])) ?></td>
                      <td><span class="pl-tag s-<?= e($t['statut']) ?>"><?= e(plStatutLabel($t['statut'])) ?></span></td>
                      <td>
                        <div class="pl-actions">
                          <a class="edit" href="traitement_edit.php?id=<?= (int) $t['id_traitement'] ?>">Modifier</a>
                          <form method="post" action="traitement_delete.php" data-confirm="Supprimer ce traitement du <?= e(plDate($t['date_traitement'])) ?> ?" data-confirm-label="Supprimer">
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
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
