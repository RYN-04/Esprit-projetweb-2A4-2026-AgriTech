<?php
// PAGE : modifier une de mes missions (agriculteur)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une mission - AgriTech';

$controller = new MissionDroneController();
$estPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) ($estPost ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));

// Seulement MA mission (sinon introuvable)
$mission = $controller->getMissionById($id, $me);
if ($mission === null) {
    header('Location: drones.php?erreur=introuvable');
    exit;
}

$drones = (new DroneController())->listDrones();
$values = ['id_drone' => $mission['id_drone'], 'date_mission' => $mission['date_mission'], 'zone' => $mission['zone'], 'statut' => $mission['statut']];
$errors = [];
$erreurCsrf = '';

if ($estPost) {
    foreach ($values as $name => $ancien) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($me, (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']);
        if (count($errors) === 0) {
            $controller->updateMission(new MissionDrone($id, $me, (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']), $id);
            header('Location: drones.php?ok=modifiee');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container drone-main">
      <h1>Modifier la mission</h1>
      <section class="drone-card" style="max-width:560px;margin-top:24px">
        <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>
        <form method="post" action="edit.php" novalidate data-validate>
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/form.php'; ?>
          <div class="drone-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="drones.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
