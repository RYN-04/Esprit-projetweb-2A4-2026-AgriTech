<?php
// PAGE : modifier un de mes matériels (agriculteur : uniquement le sien, RM6)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un matériel - AgriTech';

$controller = new MaterielController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) matParam($isPost ? $_POST : $_GET, 'id');

// Le matériel d'un autre agriculteur est traité comme introuvable
$materiel = $controller->getMaterielForUser($id, $me);
if ($materiel === null) {
    header('Location: materiel.php?erreur=introuvable');
    exit;
}

$categories = (new CategorieMaterielController())->listCategories($me);
$values = [
    'nom'              => $materiel['nom'],
    'id_categorie'     => (string) $materiel['id_categorie'],
    'etat'             => $materiel['etat'],
    'date_acquisition' => $materiel['date_acquisition'],
];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach ($values as $name => $old) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($me, $values['nom'], (int) $values['id_categorie'], $values['etat'], $values['date_acquisition'], $id);
        if (count($errors) === 0) {
            $done = $controller->updateMateriel(new Materiel($id, $me, (int) $values['id_categorie'], $values['nom'], $values['etat'], $values['date_acquisition']), $id, $me);
            header('Location: materiel.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="materiel.js?v=<?= @filemtime(__DIR__ . '/materiel.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main mat-edit">
      <a class="mat-back" href="materiel.php"><?= matIcon('back') ?>Retour à mon matériel</a>
      <div class="mat-head"><div><p class="mat-eyebrow">Matériel agricole</p><h1>Modifier « <?= e($materiel['nom']) ?> »</h1></div></div>
      <section class="mat-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="edit.php" novalidate data-materiel-form="materiel">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/form.php'; ?>
          <div class="mat-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="materiel.php">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
