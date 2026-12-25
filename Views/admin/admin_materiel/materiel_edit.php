<?php
// PAGE : modifier n'importe quelle annonce (admin : modération, prix / stock / mode inclus). Le propriétaire ne change jamais (RM7).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un matériel - AgriTech';

$controller = new MaterielController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) matParam($isPost ? $_POST : $_GET, 'id');

$materiel = $controller->getMaterielById($id);
if ($materiel === null) {
    header('Location: materiels.php?erreur=introuvable');
    exit;
}
if ((int) $materiel['archive'] === 1) {
    header('Location: materiels.php?archive=1&erreur=archive');
    exit;
}

$categories = (new CategorieMaterielController())->listCategories();
$values = matListingValues($materiel);
$errors = [];
$errorCsrf = '';
$idOwner = (int) $materiel['id_user'];

if ($isPost) {
    $values = matListingPost();
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($idOwner, $values, $id);
        if (count($errors) === 0) {
            $done = $controller->updateMateriel($controller->fromForm($id, $idOwner, $values), $id);
            header('Location: materiels.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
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

        <main class="mat-admin mat-edit">
          <a class="mat-back" href="materiels.php"><?= matIcon('back') ?>Retour au matériel</a>
          <div class="mat-head"><div><p class="mat-eyebrow">Module matériel</p><h1>Modifier « <?= e($materiel['nom']) ?> »</h1></div></div>
          <p class="mat-owner-note"><?= matIcon('user') ?><span>Propriétaire : <strong><?= e($materiel['prenom_user'] . ' ' . $materiel['nom_user']) ?></strong> — ne peut pas être changé.</span></p>
          <section class="mat-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="materiel_edit.php" novalidate data-materiel-form="materiel">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/../../materiel/includes/form.php'; ?>
              <div class="mat-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="materiels.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
