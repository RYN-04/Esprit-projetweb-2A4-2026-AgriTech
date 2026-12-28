<?php
// PAGE : ajouter une source d'énergie partagée (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Nouvelle source d'énergie - AgriTech";
$currentPage = 'energie';
$base = '../';
$pageClass = 'en-form-page';

$controller = new EnergieController();
$categories = $controller->listCategories();

$values = ['nom_energie' => '', 'id_categorie' => '', 'nouvelle_categorie' => '', 'type' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = paramString($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateEnergie($values['nom_energie'], $values['id_categorie'], $values['nouvelle_categorie'], $values['type']);
        if (count($errors) === 0) {
            $categorie = $controller->resolveCategorie($values['id_categorie'], $values['nouvelle_categorie']);
            // pas de propriétaire (null) = source partagée avec tous les agriculteurs
            $controller->addEnergie(new Energie(null, $categorie['id'], $values['nom_energie'], $values['type']));
            $controller->notifyFarmers("Nouvelle source d'énergie disponible : « " . $values['nom_energie'] . " ».");
            header('Location: energies.php?ok=ajoutee');
            exit;
        }
    }
}

$action = 'energie_add.php';
$submitLabel = 'Ajouter';
$cancelHref = 'energies.php';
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

      <div class="en-head"><div><h1>Nouvelle source d'énergie</h1><p>Elle sera visible par tous les agriculteurs.</p></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/../../energie/includes/source_form.php'; ?>
      </section>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
