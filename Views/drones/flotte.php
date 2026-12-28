<?php
// PAGE : « Notre flotte » — tous les drones avec leur photo (lecture seule)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Notre flotte - AgriTech';
$onglet = 'flotte';

$controller = new DroneController();
$drones = $controller->listDrones();
$compteurs = $controller->compteurs();
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container drone-main">
      <h1>Notre flotte</h1>
      <p>Les drones disponibles pour vos parcelles.</p>
      <?php require __DIR__ . '/includes/onglets.php'; ?>
      <?php require __DIR__ . '/includes/compteurs.php'; ?>

      <div class="flotte">
        <?php foreach ($drones as $d) { ?>
          <article class="drone-fiche">
            <?php if ($d['photo'] !== null) { ?>
              <img src="../uploads/drones/<?= e($d['photo']) ?>" alt="Drone <?= e($d['nom_drone']) ?>" loading="lazy">
            <?php } else { ?>
              <div class="sans-photo">Pas de photo</div>
            <?php } ?>
            <div>
              <h2><?= e($d['nom_drone']) ?></h2>
              <p><?= e($d['modele']) ?><br><?= e($d['type_usage']) ?>, jusqu’à <?= (float) $d['surface_max_ha'] ?> ha</p>
              <span class="drone-tag etat-<?= e(str_replace(' ', '-', $d['etat'])) ?>"><?= e($d['etat']) ?></span>
              <?php require __DIR__ . '/includes/description.php'; ?>
            </div>
          </article>
        <?php } ?>
        <?php if (count($drones) === 0) { ?><p class="drone-empty">Aucun drone pour le moment.</p><?php } ?>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
