<?php
// PAGE : formulaire pour MODIFIER une mission

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une mission - AgriTech';
$tab = 'missions';

$controller = new MissionDroneController();
$estPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) ($estPost ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));

$mission = $controller->getMissionById($id);
if ($mission === null) {
    header('Location: missions.php?erreur=introuvable');
    exit;
}

$users = $controller->listUsersForSelect();
$drones = (new DroneController())->listDrones();
$values = [
    'id_user' => $mission['id_user'], 'id_drone' => $mission['id_drone'],
    'date_mission' => $mission['date_mission'], 'zone' => $mission['zone'], 'statut' => $mission['statut'],
];
$errors = [];
$erreurCsrf = '';

if ($estPost) {
    foreach ($values as $name => $ancien) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate((int) $values['id_user'], (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']);
        if (count($errors) === 0) {
            $controller->updateMission(new MissionDrone($id, (int) $values['id_user'], (int) $values['id_drone'], $values['date_mission'], $values['zone'], $values['statut']), $id);
            header('Location: missions.php?ok=modifiee');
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
          <div class="page-header"><h1>Modifier la mission</h1></div>
          <section class="form-card">
            <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>
            <form method="post" action="mission_edit.php" novalidate data-validate>
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/includes/mission_form.php'; ?>
              <div class="form-buttons">
                <button type="submit">Enregistrer</button>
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
