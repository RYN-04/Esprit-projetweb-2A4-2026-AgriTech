<?php
// PAGE : formulaire pour AJOUTER un drone

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Ajouter un drone - AgriTech';
$tab = 'drones';

$controller = new DroneController();
$values = ['nom_drone' => '', 'modele' => '', 'etat' => 'Disponible', 'surface_max_ha' => '50', 'seuil_revision' => '5', 'type_usage' => 'Surveillance', 'description' => ''];
$photoActuelle = null;
$types = DroneController::TYPES_MISSION;
$errors = [];
$erreurCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $defaut) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    $photo = $_FILES['photo'] ?? [];
    $types = array_values(array_filter((array) ($_POST['types_mission'] ?? []), 'is_string'));
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['nom_drone'], $values['modele'], $values['etat'])
            + $controller->validateCapacites($types, $values['surface_max_ha'], $values['seuil_revision'])
            + $controller->validateFiche($values['type_usage'], $values['description']);
        if (($erreurPhoto = $controller->verifierPhoto($photo)) !== '') {
            $errors['photo'] = $erreurPhoto;
        }
        if (count($errors) === 0) {
            $nouvel = $controller->addDrone(new Drone(null, $values['nom_drone'], $values['modele'], $values['etat'], $types, (float) $values['surface_max_ha'], (int) $values['seuil_revision'], $values['type_usage'], $values['description']));
            $ok = $controller->changerPhoto($nouvel, $photo);
            header('Location: drones.php?ok=ajoute' . ($ok ? '' : '&erreur=photo'));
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
            <form method="post" action="add.php" novalidate data-validate enctype="multipart/form-data">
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
