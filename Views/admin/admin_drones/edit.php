<?php
// PAGE : formulaire pour MODIFIER un drone

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un drone - AgriTech';
$tab = 'drones';

$controller = new DroneController();
$estPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) ($estPost ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));

$drone = $controller->getDroneById($id);
if ($drone === null) {
    header('Location: drones.php?erreur=introuvable');
    exit;
}

$values = ['nom_drone' => $drone['nom_drone'], 'modele' => $drone['modele'], 'etat' => $drone['etat'],
    'surface_max_ha' => $drone['surface_max_ha'], 'seuil_revision' => $drone['seuil_revision'],
    'type_usage' => $drone['type_usage'], 'description' => (string) $drone['description']];
$photoActuelle = $drone['photo'];
$types = explode(',', $drone['types_mission']);
$errors = [];
$erreurCsrf = '';

if ($estPost) {
    foreach ($values as $name => $ancien) {
        $values[$name] = trim($_POST[$name] ?? '');
    }
    $photo = $_FILES['photo'] ?? [];
    $types = array_values(array_filter((array) ($_POST['types_mission'] ?? []), 'is_string'));
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['nom_drone'], $values['modele'], $values['etat'], $id)
            + $controller->validateCapacites($types, $values['surface_max_ha'], $values['seuil_revision'])
            + $controller->validateFiche($values['type_usage'], $values['description']);
        if (($erreurPhoto = $controller->verifierPhoto($photo)) !== '') {
            $errors['photo'] = $erreurPhoto;
        }
        if (count($errors) === 0) {
            $controller->updateDrone(new Drone($id, $values['nom_drone'], $values['modele'], $values['etat'], $types, (float) $values['surface_max_ha'], (int) $values['seuil_revision'], $values['type_usage'], $values['description']), $id);
            $ok = $controller->changerPhoto($id, $photo, isset($_POST['retirer_photo']));
            header('Location: drones.php?ok=modifie' . ($ok ? '' : '&erreur=photo'));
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
          <div class="page-header"><h1>Modifier « <?= e($drone['nom_drone']) ?> »</h1></div>
          <section class="form-card">
            <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>
            <form method="post" action="edit.php" novalidate data-validate enctype="multipart/form-data">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/includes/drone_form.php'; ?>
              <div class="form-buttons">
                <button type="submit">Enregistrer</button>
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
