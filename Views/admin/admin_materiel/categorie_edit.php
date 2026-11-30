<?php
// PAGE : modifier une catégorie de matériel (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier une catégorie - AgriTech';

$controller = new CategorieMaterielController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) matParam($isPost ? $_POST : $_GET, 'id');

$categorie = $controller->getCategorieById($id);
if ($categorie === null) {
    header('Location: categories.php?erreur=introuvable');
    exit;
}

$values = ['nom_categorie' => $categorie['nom_categorie'], 'description' => (string) $categorie['description']];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach ($values as $name => $old) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        // RM1 : le nom reste unique, la catégorie peut garder son propre nom
        $errors = $controller->validate($values['nom_categorie'], $values['description'], $id);
        if (count($errors) === 0) {
            $description = $values['description'] === '' ? null : $values['description'];
            $done = $controller->updateCategorie(new CategorieMateriel($id, $values['nom_categorie'], $description), $id);
            header('Location: categories.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
            exit;
        }
    }
}
$nbMateriels = $controller->countMateriels($id);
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
          <a class="mat-back" href="categories.php"><?= matIcon('back') ?>Retour aux catégories</a>
          <div class="mat-head"><div><p class="mat-eyebrow">Module matériel</p><h1>Modifier « <?= e($categorie['nom_categorie']) ?> »</h1><p><?= $nbMateriels ?> matériel<?= $nbMateriels > 1 ? 's' : '' ?> dans cette catégorie.</p></div></div>
          <section class="mat-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="categorie_edit.php" novalidate data-materiel-form="categorie">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <label>Nom
                <input type="text" name="nom_categorie" maxlength="<?= CategorieMaterielController::NOM_MAX ?>" value="<?= e($values['nom_categorie']) ?>" class="<?= matInvalid($errors, 'nom_categorie') ?>">
                <?= matError($errors, 'nom_categorie') ?>
              </label>
              <label>Description <span class="mat-hint">(facultatif)</span>
                <textarea name="description" data-counter maxlength="<?= CategorieMaterielController::DESCRIPTION_MAX ?>" class="<?= matInvalid($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
                <?= matError($errors, 'description') ?>
              </label>
              <div class="mat-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="categories.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
