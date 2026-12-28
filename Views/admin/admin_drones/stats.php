<?php
// PAGE : statistiques des missions (graphiques Chart.js + tableaux lisibles sans internet)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Statistiques des drones - AgriTech';
$tab = 'stats';
$stats = (new MissionDroneController())->statistiques();
$graphiques = [
    'mois' => 'Missions par mois (12 derniers)',
    'statuts' => 'Missions par statut',
    'drones' => 'Utilisation des drones (hors annulées)',
    'types' => 'Missions par type',
];
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require __DIR__ . '/includes/head.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js" defer></script>
    <script src="stats.js?v=<?= @filemtime(__DIR__ . '/stats.js') ?>" defer></script>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <main>
          <div class="page-header"><h1>Statistiques</h1></div>
          <p><strong><?= $stats['total'] ?></strong> missions · <strong><?= $stats['taux_annulation'] ?> %</strong> annulées ·
             <strong><?= $stats['surface'] ?></strong> ha couverts (missions terminées)
             <?php if ($stats['drones'] !== [] && max($stats['drones']) > 0) { ?>· drone le plus utilisé : <strong><?= e(array_key_first($stats['drones'])) ?></strong><?php } ?></p>
          <div class="stats-grid">
            <?php foreach ($graphiques as $cle => $titre) { ?>
              <section class="drone-card">
                <h2><?= e($titre) ?></h2>
                <canvas data-graphique="<?= e(json_encode(['labels' => array_keys($stats[$cle]), 'valeurs' => array_values($stats[$cle])], JSON_UNESCAPED_UNICODE)) ?>" aria-label="<?= e($titre) ?>" role="img"></canvas>
                <details>
                  <summary>Voir les chiffres</summary>
                  <table class="drone-table">
                    <?php foreach ($stats[$cle] as $label => $n) { ?><tr><td><?= e($label) ?></td><td><?= (int) $n ?></td></tr><?php } ?>
                  </table>
                </details>
              </section>
            <?php } ?>
          </div>
        </main>
        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
