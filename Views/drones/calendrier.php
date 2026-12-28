<?php
// PAGE : calendrier des missions (les réservations des autres sont anonymes)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Calendrier des drones - AgriTech';
$onglet = 'calendrier';
$moi = $me;
$pageCalendrier = 'calendrier.php';
$lienMission = 'edit.php?id=';
?>
<!DOCTYPE html>
<html lang="fr">
  <head><?php require __DIR__ . '/includes/head.php'; ?></head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container drone-main">
      <h1>Calendrier des drones</h1>
      <p>Vos missions, et les jours où un drone est déjà réservé.</p>
      <?php require __DIR__ . '/includes/onglets.php'; ?>
      <section class="drone-card"><?php require __DIR__ . '/includes/grille.php'; ?></section>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
