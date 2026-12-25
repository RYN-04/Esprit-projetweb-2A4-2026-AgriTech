<?php
// PAGE : modifier une de mes annonces (agriculteur : uniquement la sienne, RM6) — prix, stock, mode, seuil inclus

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une annonce - AgriTech';

$controller = new MaterielController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) matParam($isPost ? $_POST : $_GET, 'id');

// Le matériel d'un autre agriculteur est traité comme introuvable
$materiel = $controller->getMaterielForUser($id, $me);
if ($materiel === null) {
    header('Location: mes_materiels.php?erreur=introuvable');
    exit;
}
if ((int) $materiel['archive'] === 1) {
    header('Location: mes_materiels.php?archive=1&erreur=archive');
    exit;
}

$categories = (new CategorieMaterielController())->listCategories($me);
$values = matListingValues($materiel);
$errors = [];
$errorCsrf = '';

if ($isPost) {
    $values = matListingPost();
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($me, $values, $id);
        if (count($errors) === 0) {
            $done = $controller->updateMateriel($controller->fromForm($id, $me, $values), $id, $me);
            header('Location: mes_materiels.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="materiel.js?v=<?= @filemtime(__DIR__ . '/materiel.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main mat-edit">
      <a class="mat-back" href="mes_materiels.php"><?= matIcon('back') ?>Retour à mes annonces</a>
      <div class="mat-head"><div><p class="mat-eyebrow">Mes annonces</p><h1>Modifier « <?= e($materiel['nom']) ?> »</h1></div></div>
      <section class="mat-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="edit.php" novalidate data-materiel-form="materiel">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/form.php'; ?>
          <div class="mat-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="mes_materiels.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
