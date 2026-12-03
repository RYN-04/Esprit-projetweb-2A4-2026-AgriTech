<?php
// PAGE : modifier une de mes plantes (agriculteur : uniquement la sienne, RP3)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une plante - AgriTech';

$controller = new PlanteController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) plParam($isPost ? $_POST : $_GET, 'id');

// La plante d'un autre agriculteur est traitée comme introuvable
$plante = $controller->getPlanteById($id, $me);
if ($plante === null) {
    header('Location: plantes.php?erreur=introuvable');
    exit;
}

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
        $errors = $controller->validatePlante($values, $me, $id);
        if (count($errors) === 0) {
            $done = $controller->updatePlante(new Plante($id, $me, $values['nom'], $values['description'] !== '' ? $values['description'] : null, $values['type']), $id, $me);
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
    <link rel="stylesheet" href="plantes.css?v=<?= @filemtime(__DIR__ . '/plantes.css') ?>">
    <script src="plantes.js?v=<?= @filemtime(__DIR__ . '/plantes.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container pl-main pl-edit">
      <a class="pl-back" href="plantes.php"><?= plIcon('back') ?>Retour à mes plantes</a>
      <div class="pl-head"><div><p class="pl-eyebrow">Plantes et traitements</p><h1>Modifier « <?= e($plante['nom']) ?> »</h1></div></div>
      <section class="pl-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="plante_edit.php" novalidate data-plante-form="plante">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/plante_form.php'; ?>
          <div class="pl-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="plantes.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
