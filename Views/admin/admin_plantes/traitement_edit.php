<?php
// PAGE : modifier un traitement (admin : n'importe lequel, la plante du traitement ne change pas)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un traitement - AgriTech';
$tab = 'traitements';

$controller = new PlanteController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) plParam($isPost ? $_POST : $_GET, 'id');

$traitement = $controller->getTraitementById($id);
if ($traitement === null) {
    header('Location: traitements.php?erreur=introuvable');
    exit;
}
$idPlante = (int) $traitement['id_plante'];
$fixedPlante = ['nom' => $traitement['nom_plante']];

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
        $errors = $controller->validateTraitement($values, null, $id, (string) $traitement['statut']);
        if (count($errors) === 0) {
            $done = $controller->updateTraitement(new Traitement($id, $idPlante, $values['description'], $values['date_traitement'], $values['statut']), $id, null);
            header('Location: traitements.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <?php require __DIR__ . '/includes/assets.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="pl-admin">
          <a class="pl-back" href="traitements.php"><?= plIcon('back') ?>Retour aux traitements</a>
          <div class="pl-head"><div><p class="pl-eyebrow">Module plantes et traitements</p><h1>Modifier le traitement de « <?= e($traitement['nom_plante']) ?> »</h1></div></div>
          <section class="pl-card narrow">
            <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
            <form method="post" action="traitement_edit.php" novalidate data-plante-form="traitement" data-ancien-statut="<?= e($traitement['statut']) ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <?php require __DIR__ . '/../../plantes/includes/traitement_form.php'; ?>
              <div class="pl-buttons">
                <button type="submit">Enregistrer</button>
                <a class="button outline" href="traitements.php">Annuler</a>
              </div>
            </form>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
