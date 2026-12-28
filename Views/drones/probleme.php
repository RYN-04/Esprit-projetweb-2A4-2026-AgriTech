<?php
// PAGE : problème détecté pendant une mission -> traitement planifié (module Plantes)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Signaler un problème - AgriTech';
$onglet = 'missions';

$controller = new MissionDroneController();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$mission = $controller->getDetail($id, $me);
if ($mission === null || $mission['statut'] !== 'Terminée' || $mission['id_plante'] === null || $mission['id_traitement'] !== null) {
    header('Location: drones.php?erreur=traitement');
    exit;
}

$values = ['description' => '', 'date_traitement' => date('Y-m-d', strtotime('+1 day'))];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $nom => $v) {
        $values[$nom] = is_string($_POST[$nom] ?? null) ? trim($_POST[$nom]) : '';
    }
    if (!csrfCheck()) {
        $errors['general'] = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->creerTraitement($id, $me, $values['description'], $values['date_traitement']);
        if ($errors === []) {
            header('Location: drones.php?ok=traitement');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head><?php require __DIR__ . '/includes/head.php'; ?></head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container drone-main">
      <h1>Signaler un problème</h1>
      <p>Mission « <?= e($mission['zone']) ?> » — plante : <strong><?= e($mission['nom_plante']) ?></strong>. Un traitement planifié sera créé.</p>
      <section class="drone-card" style="max-width:560px;margin-top:24px">
        <?php foreach (['general', 'id_plante', 'statut'] as $c) { if (isset($errors[$c])) { ?><p class="alert error"><?= e($errors[$c]) ?></p><?php } } ?>
        <form method="post" action="probleme.php" novalidate data-validate>
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <label>Problème observé et traitement prévu
            <textarea name="description" rows="4" data-required data-min="3" data-max="500" data-label="La description"><?= e($values['description']) ?></textarea>
            <?php if (isset($errors['description'])) { ?><span class="field-error"><?= e($errors['description']) ?></span><?php } ?>
          </label>
          <label>Date du traitement
            <input type="date" name="date_traitement" value="<?= e($values['date_traitement']) ?>" min="<?= date('Y-m-d') ?>" data-required data-date data-label="La date">
            <?php if (isset($errors['date_traitement'])) { ?><span class="field-error"><?= e($errors['date_traitement']) ?></span><?php } ?>
          </label>
          <div class="drone-buttons">
            <button type="submit">Créer le traitement</button>
            <a class="button outline" href="drones.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
