<?php
// PAGE : mes productions / consommations d'énergie (agriculteur : uniquement mes données)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Énergie - AgriTech';
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];

// Filtres et tri lus dans l'adresse (le Controller ignore les valeurs invalides)
$filters = [
    'type_operation' => paramString($_GET, 'type_operation'),
    'id_energie'     => paramString($_GET, 'id_energie'),
    'date_debut'     => paramString($_GET, 'date_debut'),
    'date_fin'       => paramString($_GET, 'date_fin'),
];
$tri = paramString($_GET, 'tri');
$ordre = (paramString($_GET, 'ordre') === 'asc') ? 'asc' : 'desc';

// Validation des filtres côté PHP (mêmes règles que energie.js) : un filtre invalide est retiré
$errors = [];
foreach (['date_debut', 'date_fin'] as $name) {
    if ($filters[$name] !== '' && !$controller->isValidDate($filters[$name])) {
        $errors[$name] = 'Date invalide.';
        $filters[$name] = '';
    }
}
if ($filters['date_debut'] !== '' && $filters['date_fin'] !== '' && $filters['date_debut'] > $filters['date_fin']) {
    $errors['date_fin'] = 'La date de fin doit être après la date de début.';
    $filters['date_debut'] = '';
    $filters['date_fin'] = '';
}
if ($filters['type_operation'] !== '' && !in_array($filters['type_operation'], EnergieController::TYPES_OPERATION, true)) {
    $filters['type_operation'] = '';
}

// Enregistrement de la limite mensuelle (champ vide = supprimer la limite)
$erreurLimite = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saisie = paramString($_POST, 'limite');
    $valeur = $saisie === '' ? null : $controller->parseQuantite($saisie);
    if (!csrfCheck()) {
        $erreurLimite = 'Requête invalide. Rechargez la page et réessayez.';
    } elseif ($saisie !== '' && $valeur === null) {
        $erreurLimite = 'La limite doit être un nombre supérieur à 0 (2 décimales maximum).';
    } elseif (!$controller->setLimite($me, $valeur)) {
        $erreurLimite = 'Impossible d\'enregistrer : importez migration_energie_limite.sql.';
    } else {
        header('Location: installations.php?ok=limite');
        exit;
    }
}
$etat = $controller->getEtatLimite($me);

$records = $controller->listRecords($me, $filters, $tri, $ordre);
$totals = $controller->getTotals($me, $filters);
$energies = $controller->listEnergies($me);
$filtered = $filters['type_operation'] !== '' || $filters['id_energie'] !== '' || $filters['date_debut'] !== '' || $filters['date_fin'] !== '';

// Titre de colonne triable : garde les filtres, inverse l'ordre si on reclique
$lienTri = function (string $colonne, string $label) use ($filters, $tri, $ordre): string {
    $nouvelOrdre = ($tri === $colonne && $ordre === 'asc') ? 'desc' : 'asc';
    $params = array_merge($filters, ['tri' => $colonne, 'ordre' => $nouvelOrdre]);
    $fleche = ($tri === $colonne) ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="installations.php?' . e(http_build_query($params)) . '">' . e($label) . $fleche . '</a>';
};

$message = '';
$ok = paramString($_GET, 'ok');
if ($ok === 'ajoute')   { $message = 'Enregistrement ajouté.'; }
if ($ok === 'modifie')  { $message = 'Enregistrement modifié.'; }
if ($ok === 'supprime') { $message = 'Enregistrement supprimé.'; }
if ($ok === 'limite')   { $message = 'Limite mensuelle mise à jour.'; }
$erreur = '';
$err = paramString($_GET, 'erreur');
if ($err === 'introuvable') { $erreur = 'Enregistrement introuvable.'; }
if ($err === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }

$kwh = function (float $v): string {
    return number_format($v, 2, ',', ' ') . ' kWh';
};
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="energie.css?v=<?= @filemtime(__DIR__ . '/energie.css') ?>">
    <script src="energie.js?v=<?= @filemtime(__DIR__ . '/energie.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container en-main">
      <div class="en-head">
        <div>
          <h1>Énergie</h1>
          <p>Suivez votre production et votre consommation d'énergie.</p>
        </div>
        <div class="en-head-buttons">
          <a class="button outline" href="sources.php">Mes sources d'énergie</a>
          <a class="button" href="add.php">+ Nouvel enregistrement</a>
        </div>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

      <section class="en-totals" aria-label="Totaux">
        <article class="en-total"><span>Production</span><strong><?= e($kwh($totals['production'])) ?></strong></article>
        <article class="en-total"><span>Consommation</span><strong><?= e($kwh($totals['consommation'])) ?></strong></article>
        <article class="en-total"><span>Solde</span><strong><?= e($kwh($totals['solde'])) ?></strong></article>
      </section>

      <section class="en-limit <?= $etat ? e($etat['couleur']) : '' ?>" aria-label="Limite mensuelle">
        <h2>Limite de consommation du mois</h2>
        <?php if ($etat): ?>
          <p><strong><?= e($kwh($etat['total'])) ?></strong> sur <?= e($kwh($etat['limite'])) ?> (<?= e(number_format($etat['pct'], 0, ',', ' ')) ?> %)</p>
          <div class="en-bar"><div style="width: <?= (int) min(100, $etat['pct']) ?>%"></div></div>
          <?php if ($etat['pct'] >= 100): ?>
            <p class="en-warn" role="alert">⛔ Limite mensuelle atteinte ou dépassée !</p>
          <?php elseif ($etat['pct'] >= 80): ?>
            <p class="en-warn" role="alert">⚠️ Attention : vous approchez de votre limite mensuelle.</p>
          <?php endif; ?>
        <?php else: ?>
          <p>Aucune limite définie.</p>
        <?php endif; ?>
        <form method="post" action="installations.php" novalidate class="en-limit-form">
          <?= csrfField() ?>
          <input type="text" inputmode="decimal" name="limite" aria-label="Limite en kWh" placeholder="Limite en kWh (vide = aucune)" value="<?= $etat ? e(number_format($etat['limite'], 2, '.', '')) : '' ?>">
          <button type="submit">Enregistrer</button>
        </form>
        <?php if ($erreurLimite !== ''): ?><span class="field-error"><?= e($erreurLimite) ?></span><?php endif; ?>
      </section>

      <form method="get" action="installations.php" novalidate data-energie-form="filtre" class="en-filters">
        <label>Type
          <select name="type_operation">
            <option value="">Tous</option>
            <?php foreach (EnergieController::TYPES_OPERATION as $type): ?>
              <option value="<?= e($type) ?>" <?= $filters['type_operation'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Énergie
          <select name="id_energie">
            <option value="">Toutes</option>
            <?php foreach ($energies as $en): ?>
              <option value="<?= (int) $en['id_energie'] ?>" <?= $filters['id_energie'] === (string) $en['id_energie'] ? 'selected' : '' ?>><?= e($en['nom_energie']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Du
          <input type="date" name="date_debut" value="<?= e($filters['date_debut']) ?>" class="<?= invalidClass($errors, 'date_debut') ?>">
          <?= fieldError($errors, 'date_debut') ?>
        </label>
        <label>Au
          <input type="date" name="date_fin" value="<?= e($filters['date_fin']) ?>" class="<?= invalidClass($errors, 'date_fin') ?>">
          <?= fieldError($errors, 'date_fin') ?>
        </label>
        <?php if ($tri !== ''): ?>
          <input type="hidden" name="tri" value="<?= e($tri) ?>">
          <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
        <?php endif; ?>
        <div class="en-filter-buttons">
          <button type="submit">Filtrer</button>
          <?php if ($filtered || $tri !== ''): ?><a class="reset" href="installations.php">Réinitialiser</a><?php endif; ?>
        </div>
      </form>

      <div class="en-table-wrap">
        <table class="en-table">
          <tr>
            <th><?= $lienTri('date_operation', 'Date') ?></th>
            <th><?= $lienTri('type_operation', 'Type') ?></th>
            <th><?= $lienTri('nom_energie', 'Énergie') ?></th>
            <th>Catégorie</th>
            <th class="num"><?= $lienTri('quantite', 'Quantité') ?></th>
            <th>Actions</th>
          </tr>
          <?php foreach ($records as $r): ?>
            <tr>
              <td><?= e(date('d/m/Y', strtotime($r['date_operation']))) ?></td>
              <td><span class="en-tag <?= e(strtolower($r['type_operation'])) ?>"><?= e($r['type_operation']) ?></span></td>
              <td><?= e($r['nom_energie']) ?></td>
              <td><?= e($r['nom_categorie']) ?></td>
              <td class="num"><?= e($kwh((float) $r['quantite'])) ?></td>
              <td>
                <div class="en-actions">
                  <a class="edit" href="edit.php?id=<?= (int) $r['id_pc'] ?>">Modifier</a>
                  <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer cet enregistrement ? Cette action est définitive." data-confirm-label="Supprimer">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id_pc'] ?>">
                    <button type="submit" class="delete">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($records) === 0): ?>
            <tr><td colspan="6" class="en-empty"><?= $filtered ? 'Aucun enregistrement pour ces filtres.' : "Aucun enregistrement pour l'instant." ?></td></tr>
          <?php endif; ?>
        </table>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
