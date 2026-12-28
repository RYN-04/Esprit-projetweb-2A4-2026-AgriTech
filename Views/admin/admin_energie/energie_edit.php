<?php
// PAGE : modifier une source d'énergie (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Modifier une source d'énergie - AgriTech";
$currentPage = 'energie';
$base = '../';
$pageClass = 'en-form-page';

$controller = new EnergieController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) paramString($isPost ? $_POST : $_GET, 'id');

$energie = $controller->getEnergieById($id);
if ($energie === null) {
    header('Location: energies.php?erreur=introuvable');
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
            // on garde le propriétaire actuel de la source
            $owner = $energie['id_user'] === null ? null : (int) $energie['id_user'];
            $controller->updateEnergie(new Energie($id, $categorie['id'], $values['nom_energie'], $values['type'], $owner), $id);
            if ($owner !== null) {
                $controller->notifyUser($owner, "L'administrateur a modifié votre source d'énergie « " . $values['nom_energie'] . " ».");
            }
            header('Location: energies.php?ok=modifiee');
            exit;
        }
    }
}

$action = 'energie_edit.php';
$submitLabel = 'Enregistrer';
$cancelHref = 'energies.php';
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

      <div class="en-head"><div><h1>Modifier la source d'énergie</h1></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/../../energie/includes/source_form.php'; ?>
      </section>

    <?php require __DIR__ . '/includes/page_end.php'; ?>
  </body>
</html>
