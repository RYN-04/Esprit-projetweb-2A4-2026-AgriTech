<?php
// PAGE : modifier un de mes traitements (agriculteur : uniquement ceux de ses plantes, RP3)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un traitement - AgriTech';

$controller = new PlanteController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) plParam($isPost ? $_POST : $_GET, 'id');

// Le traitement d'une plante d'un autre agriculteur est traité comme introuvable
$traitement = $controller->getTraitementById($id, $me);
if ($traitement === null) {
    header('Location: traitements.php?erreur=introuvable');
    exit;
}
$idPlante = (int) $traitement['id_plante'];
$fixedPlante = ['nom' => $traitement['nom_plante']]; // la plante d'un traitement ne change pas

$values = [
    'id_plante'       => (string) $idPlante,
    'description'     => (string) $traitement['description'],
    'date_traitement' => (string) $traitement['date_traitement'],
    'statut'          => (string) $traitement['statut'],
];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach (['description', 'date_traitement', 'statut'] as $name) {
        $values[$name] = plParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateTraitement($values, $me, $id, (string) $traitement['statut']);
        if (count($errors) === 0) {
            $done = $controller->updateTraitement(new Traitement($id, $idPlante, $values['description'], $values['date_traitement'], $values['statut']), $id, $me);
            header('Location: traitements.php?' . ($done ? 'id_plante=' . $idPlante . '&ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="plantes.css?v=<?= @filemtime(__DIR__ . '/plantes.css') ?>">
    <script src="plantes.js?v=<?= @filemtime(__DIR__ . '/plantes.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container pl-main pl-edit">
      <a class="pl-back" href="traitements.php?id_plante=<?= $idPlante ?>"><?= plIcon('back') ?>Retour aux traitements</a>
      <div class="pl-head"><div><p class="pl-eyebrow">Plantes et traitements</p><h1>Modifier le traitement de « <?= e($traitement['nom_plante']) ?> »</h1></div></div>
      <section class="pl-card narrow">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <form method="post" action="traitement_edit.php" novalidate data-plante-form="traitement" data-ancien-statut="<?= e($traitement['statut']) ?>">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php require __DIR__ . '/includes/traitement_form.php'; ?>
          <div class="pl-buttons">
            <button type="submit">Enregistrer</button>
            <a class="button outline" href="traitements.php?id_plante=<?= $idPlante ?>">Annuler</a>
          </div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
