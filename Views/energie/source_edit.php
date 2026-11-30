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
    'nom_energie'  => $energie['nom_energie'],
    'id_categorie' => (string) $energie['id_categorie'],
    'type'         => $energie['type'],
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
        $errors = $controller->validateEnergie($values['nom_energie'], (int) $values['id_categorie'], $values['type']);
        if (count($errors) === 0) {
            $done = $controller->updateEnergie(new Energie($id, (int) $values['id_categorie'], $values['nom_energie'], $values['type'], $me), $id, $me);
            header('Location: sources.php?' . ($done ? 'ok=modifiee' : 'erreur=introuvable'));
            exit;
        }
    }
}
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

    <main class="container en-main">
      <div class="en-head"><div><h1>Modifier ma source d'énergie</h1></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="source_edit.php" novalidate data-energie-form="energie" class="en-form">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <label>Nom
            <input type="text" name="nom_energie" maxlength="100" value="<?= e($values['nom_energie']) ?>" class="<?= invalidClass($errors, 'nom_energie') ?>">
            <?= fieldError($errors, 'nom_energie') ?>
          </label>
          <label>Catégorie
            <select name="id_categorie" class="<?= invalidClass($errors, 'id_categorie') ?>">
              <option value="">Choisir…</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id_categorie'] ?>" <?= $values['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= fieldError($errors, 'id_categorie') ?>
          </label>
          <label>Type
            <input type="text" name="type" maxlength="50" value="<?= e($values['type']) ?>" class="<?= invalidClass($errors, 'type') ?>">
            <?= fieldError($errors, 'type') ?>
          </label>
          <div class="en-form-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="sources.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
