<?php
// PAGE : ajouter une source d'énergie (agriculteur) — formulaire sur sa propre page, centré

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Nouvelle source d'énergie - AgriTech";
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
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
            // « Autres » : la catégorie est créée (ou retrouvée) et rejoint la liste normale
            $categorie = $controller->resolveCategorie($values['id_categorie'], $values['nouvelle_categorie']);
            // le propriétaire vient de la session, jamais du formulaire
            $controller->addEnergie(new Energie(null, $categorie['id'], $values['nom_energie'], $values['type'], $me));

            $message = currentUserName() . " a ajouté la source « " . $values['nom_energie'] . " »";
            if ($categorie['creee']) {
                $message .= " dans une nouvelle catégorie « " . $values['nouvelle_categorie'] . " »";
            }
            $controller->notifyAdmins($message . '.');

            header('Location: sources.php?ok=ajoutee');
            exit;
        }
    }
}

$action = 'source_add.php';
$submitLabel = 'Ajouter';
$cancelHref = 'sources.php';
$idHidden = null;
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="energie.css?v=<?= @filemtime(__DIR__ . '/energie.css') ?>">
    <script src="energie.js?v=<?= @filemtime(__DIR__ . '/energie.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container en-main en-form-page">
      <div class="en-head"><div><h1>Nouvelle source d'énergie</h1><p>Vous ne trouvez pas votre catégorie ? Choisissez « Autres » pour l'ajouter.</p></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/source_form.php'; ?>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
