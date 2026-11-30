<?php
// PAGE : modifier une source d'énergie (admin)

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Modifier une source d'énergie - AgriTech";
$currentPage = 'energie';
$base = '../';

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
            $controller->updateEnergie(new Energie($id, (int) $values['id_categorie'], $values['nom_energie'], $values['type']), $id);
            header('Location: energies.php?ok=modifiee');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="../../energie/energie.css?v=<?= @filemtime(__DIR__ . '/../../energie/energie.css') ?>">
    <script src="../../energie/energie.js?v=<?= @filemtime(__DIR__ . '/../../energie/energie.js') ?>" defer></script>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main>
          <div class="en-head"><div><h1>Modifier la source d'énergie</h1></div></div>

          <section class="en-card">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="energie_edit.php" novalidate data-energie-form="energie" class="en-form">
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
                <a class="button outline" href="energies.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
