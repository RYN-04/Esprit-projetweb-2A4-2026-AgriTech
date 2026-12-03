<?php
// PAGE : modifier une plante (admin : n'importe quelle plante, le propriétaire ne change pas)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une plante - AgriTech';
$tab = 'plantes';

$controller = new PlanteController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) plParam($isPost ? $_POST : $_GET, 'id');

$plante = $controller->getPlanteById($id);
if ($plante === null) {
    header('Location: plantes.php?erreur=introuvable');
    exit;
}
$idOwner = (int) $plante['id_user'];

$values = [
    'nom'         => (string) $plante['nom'],
    'type'        => (string) $plante['type'],
    'description' => (string) ($plante['description'] ?? ''),
];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach ($values as $name => $old) {
        $values[$name] = plParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validatePlante($values, $idOwner, $id);
        if (count($errors) === 0) {
            // null = admin : pas de contrôle du propriétaire
            $done = $controller->updatePlante(new Plante($id, $idOwner, $values['nom'], $values['description'] !== '' ? $values['description'] : null, $values['type']), $id, null);
            header('Location: plantes.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <?php require __DIR__ . '/includes/assets.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="pl-admin">
          <a class="pl-back" href="plantes.php"><?= plIcon('back') ?>Retour aux plantes</a>
          <div class="pl-head"><div><p class="pl-eyebrow">Module plantes et traitements</p><h1>Modifier « <?= e($plante['nom']) ?> » de <?= e($plante['prenom'] . ' ' . $plante['nom_user']) ?></h1></div></div>
          <section class="pl-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="plante_edit.php" novalidate data-plante-form="plante">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/../../plantes/includes/plante_form.php'; ?>
              <div class="pl-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="plantes.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
