<?php
// PAGE : formulaire pour AJOUTER un drone

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Ajouter un drone - AgriTech';
$tab = 'drones';

$controller = new DroneController();
$values = ['nom_drone' => '', 'modele' => '', 'etat' => 'Disponible'];
$errors = [];
$erreurCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $defaut) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['nom_drone'], $values['modele'], $values['etat']);
        if (count($errors) === 0) {
            $controller->addDrone(new Drone(null, $values['nom_drone'], $values['modele'], $values['etat']));
            header('Location: drones.php?ok=ajoute');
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
          <div class="page-header"><h1>Ajouter un drone</h1><p>Enregistrez un nouveau drone.</p></div>
          <section class="form-card">
            <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>
            <form method="post" action="add.php" novalidate data-validate>
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/drone_form.php'; ?>
              <div class="form-buttons">
                <button type="submit">Ajouter</button>
                <a class="button outline" href="drones.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
