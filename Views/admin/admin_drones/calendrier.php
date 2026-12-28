<?php
// PAGE : calendrier de toutes les missions (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Calendrier des drones - AgriTech';
$tab = 'calendrier';
$moi = 0;
$pageCalendrier = 'calendrier.php';
$lienMission = 'mission_edit.php?id=';
?>
<!DOCTYPE html>
<html lang="fr">
  <head><?php require __DIR__ . '/includes/head.php'; ?></head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>
        <main>
          <div class="page-header"><h1>Calendrier</h1><p>Occupation des drones.</p></div>
          <?php require __DIR__ . '/../../drones/includes/grille.php'; ?>
        </main>
        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
