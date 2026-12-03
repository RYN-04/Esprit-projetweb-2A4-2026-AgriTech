<?php
// PAGE : ajouter une catégorie d'énergie (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Nouvelle catégorie - AgriTech";
$currentPage = 'energie';
$base = '../';
$pageClass = 'en-form-page';

$controller = new EnergieController();
$values = ['nom_categorie' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['nom_categorie'] = paramString($_POST, 'nom_categorie');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateCategorie($values['nom_categorie']);
        if (count($errors) === 0) {
            $controller->addCategorie(new CategorieEnergie(null, $values['nom_categorie']));
            header('Location: categories.php?ok=ajoutee');
            exit;
        }
    }
}

$action = 'categorie_add.php';
$submitLabel = 'Ajouter';
$idHidden = null;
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

      <div class="en-head"><div><h1>Nouvelle catégorie</h1><p>Elle sera proposée à tous les agriculteurs.</p></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/categorie_form.php'; ?>
      </section>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
