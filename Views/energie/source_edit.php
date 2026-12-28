<?php
// PAGE : modifier une de mes sources d'énergie (agriculteur : uniquement les miennes)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Modifier une source d'énergie - AgriTech";
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) paramString($isPost ? $_POST : $_GET, 'id');

// Une source partagée ou celle d'un autre agriculteur est traitée comme introuvable
$energie = $controller->getEnergieOwned($id, $me);
if ($energie === null) {
    header('Location: sources.php?erreur=introuvable');
    exit;
}

$categories = $controller->listCategories();
$values = [
    'nom_energie'        => $energie['nom_energie'],
    'id_categorie'       => (string) $energie['id_categorie'],
    'nouvelle_categorie' => '',
    'type'               => $energie['type'],
];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach ($values as $name => $old) {
        $values[$name] = paramString($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateEnergie($values['nom_energie'], $values['id_categorie'], $values['nouvelle_categorie'], $values['type']);
        if (count($errors) === 0) {
            $categorie = $controller->resolveCategorie($values['id_categorie'], $values['nouvelle_categorie']);
            $done = $controller->updateEnergie(new Energie($id, $categorie['id'], $values['nom_energie'], $values['type'], $me), $id, $me);
            if ($done && $categorie['creee']) {
                $controller->notifyAdmins(currentUserName() . " a créé la catégorie « " . $values['nouvelle_categorie'] . " ».");
            }
            header('Location: sources.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
            exit;
        }
    }
}

$action = 'source_edit.php';
$submitLabel = 'Enregistrer';
$cancelHref = 'sources.php';
$idHidden = $id;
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
      <div class="en-head"><div><h1>Modifier ma source d'énergie</h1></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/source_form.php'; ?>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
