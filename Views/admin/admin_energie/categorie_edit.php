<?php
// PAGE : modifier une catégorie d'énergie (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Modifier une catégorie - AgriTech";
$currentPage = 'energie';
$base = '../';
$pageClass = 'en-form-page';

$controller = new EnergieController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) paramString($isPost ? $_POST : $_GET, 'id');

$categorie = $controller->getCategorieById($id);
if ($categorie === null) {
    header('Location: categories.php?erreur=introuvable');
    exit;
}

$values = ['nom_categorie' => $categorie['nom_categorie']];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    $values['nom_categorie'] = paramString($_POST, 'nom_categorie');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateCategorie($values['nom_categorie'], $id);
        if (count($errors) === 0) {
            $done = $controller->updateCategorie(new CategorieEnergie($id, $values['nom_categorie']), $id);
            header('Location: categories.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
            exit;
        }
    }
}

$action = 'categorie_edit.php';
$submitLabel = 'Enregistrer';
$idHidden = $id;
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../../energie/energie.css?v=<?= @filemtime(__DIR__ . '/../../energie/energie.css') ?>">
    <script src="../../energie/energie.js?v=<?= @filemtime(__DIR__ . '/../../energie/energie.js') ?>" defer></script>
  </head>
  <body>
    <?php require __DIR__ . '/includes/page_start.php'; ?>

      <div class="en-head"><div><h1>Modifier la catégorie</h1></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/categorie_form.php'; ?>
      </section>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
