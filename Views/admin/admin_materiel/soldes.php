<?php
// PAGE : paiements et points (admin) — total des recharges Stripe, points en circulation, commissions,
// historique de tous les utilisateurs avec recherche et filtre. Lecture seule : l'admin ne modifie aucun solde.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Paiements et points - AgriTech';
$tab = 'soldes';

$sc = new SoldeController();
$filters = ['q' => matParam($_GET, 'q'), 'type' => matParam($_GET, 'type')];
$mouvements = $sc->listMouvements(null, $filters);
$stats = $sc->getStats();
$hasFilters = $filters['q'] !== '' || $filters['type'] !== '';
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
              <h1>Paiements et points</h1>
              <p>Recharges Stripe et mouvements de points des utilisateurs. AgriTech garde <?= SoldeController::COMMISSION_POURCENT ?> % de chaque vente et de chaque réservation terminée.</p>
            </div>
          </div>
          <div class="mat-toolbar">
            <?php require __DIR__ . '/includes/tabs.php'; ?>
          </div>

          <div class="mat-stats mat-stats-4">
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('card') ?></span><div><span>Recharges payées</span><strong><?= e(number_format($stats['euros'], 2, ',', ' ')) ?> €</strong></div></div>
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('wallet') ?></span><div><span>Soldes des utilisateurs</span><strong><?= e(matPoints($stats['soldes'])) ?></strong></div></div>
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('calendar') ?></span><div><span>Bloqués (réservations)</span><strong><?= e(matPoints($stats['bloques'])) ?></strong></div></div>
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Commissions AgriTech</span><strong><?= e(matPoints($stats['commissions'])) ?></strong></div></div>
          </div>

          <form method="get" action="soldes.php" class="mat-filters" novalidate data-materiel-form="filtre" role="search">
            <label class="mat-filter-search">
              <span class="mat-sr">Rechercher</span>
              <span class="mat-input-icon"><?= matIcon('search') ?>
                <input type="search" name="q" maxlength="150" placeholder="Utilisateur, email ou opération…" value="<?= e($filters['q']) ?>">
              </span>
            </label>
            <label>Type
              <select name="type">
                <option value="">Tous</option>
                <?php foreach (SoldeController::TYPES as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $filters['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="mat-filter-buttons">
              <button type="submit">Filtrer</button>
              <?php if ($hasFilters): ?><a class="reset" href="soldes.php">Réinitialiser</a><?php endif; ?>
            </div>
          </form>

          <p class="mat-count"><?= count($mouvements) ?> mouvement<?= count($mouvements) > 1 ? 's' : '' ?><?= count($mouvements) === 200 ? ' (les 200 derniers)' : '' ?></p>
          <?php $avecUtilisateur = true; require __DIR__ . '/../../materiel/includes/mouvements.php'; ?>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
