<?php
// PAGE : formulaire pour AJOUTER une mission

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Ajouter une mission - AgriTech';
$tab = 'missions';

$controller = new MissionDroneController();
$users = $controller->listUsersForSelect();
$drones = (new DroneController())->listDrones();
$values = ['id_user' => '', 'id_drone' => (int) ($_GET['id_drone'] ?? 0) ?: '', 'date_mission' => '', 'zone' => '', 'statut' => 'Planifiée'];
$errors = [];
$erreurCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $defaut) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate((int) $values['id_user'], (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']);
        if (count($errors) === 0) {
            $controller->addMission(new MissionDrone(null, (int) $values['id_user'], (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']));
            header('Location: missions.php?ok=ajoutee');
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
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main>
          <div class="page-header"><h1>Ajouter une mission</h1><p>Planifiez une mission de drone.</p></div>
          <section class="form-card">
            <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>
            <form method="post" action="mission_add.php" novalidate data-validate>
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/mission_form.php'; ?>
              <div class="form-buttons">
                <button type="submit">Ajouter</button>
                <a class="button outline" href="missions.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
