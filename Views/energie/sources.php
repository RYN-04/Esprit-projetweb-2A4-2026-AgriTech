<?php
// PAGE : sources d'énergie (agriculteur) — voir les sources partagées + ajouter / gérer les miennes

require_once __DIR__ . '/includes/init.php';

$pageTitle = "Sources d'énergie - AgriTech";
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
$categories = $controller->listCategories();

$values = ['nom_energie' => '', 'id_categorie' => '', 'type' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = paramString($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateEnergie($values['nom_energie'], (int) $values['id_categorie'], $values['type']);
        if (count($errors) === 0) {
            // le propriétaire vient de la session, jamais du formulaire
            $controller->addEnergie(new Energie(null, (int) $values['id_categorie'], $values['nom_energie'], $values['type'], $me));
            header('Location: sources.php?ok=ajoutee');
            exit;
        }
    }
}

$energies = $controller->listEnergies($me);

$message = '';
$ok = paramString($_GET, 'ok');
if ($ok === 'ajoutee')   { $message = "Source d'énergie ajoutée."; }
if ($ok === 'modifiee')  { $message = "Source d'énergie modifiée."; }
if ($ok === 'supprimee') { $message = "Source d'énergie supprimée."; }
$erreur = '';
$err = paramString($_GET, 'erreur');
if ($err === 'utilisee')    { $erreur = 'Impossible de supprimer: déjà utilisée'; }
if ($err === 'introuvable') { $erreur = "Source d'énergie introuvable."; }
if ($err === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }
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
      <div class="en-head">
        <div><h1>Sources d'énergie</h1><p>Ajoutez vos propres sources (visibles par vous seul). Les sources partagées viennent de l'administrateur.</p></div>
        <a class="button outline" href="installations.php">← Mes enregistrements</a>
      </div>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <section class="en-card">
        <h2>Ajouter une source d'énergie</h2>
        <form method="post" action="sources.php" novalidate data-energie-form="energie" class="en-form">
          <?= csrfField() ?>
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
          <label>Type (ex : Électrique, Carburant)
            <input type="text" name="type" maxlength="50" value="<?= e($values['type']) ?>" class="<?= invalidClass($errors, 'type') ?>">
            <?= fieldError($errors, 'type') ?>
          </label>
          <div class="en-form-buttons"><button type="submit">Ajouter</button></div>
        </form>
      </section>

      <div class="en-table-wrap">
        <table class="en-table">
          <tr><th>Source</th><th>Catégorie</th><th>Type</th><th>Origine</th><th>Actions</th></tr>
          <?php foreach ($energies as $en): ?>
            <?php $mine = $en['id_user'] !== null && (int) $en['id_user'] === $me; ?>
            <tr>
              <td><?= e($en['nom_energie']) ?></td>
              <td><?= e($en['nom_categorie']) ?></td>
              <td><?= e($en['type']) ?></td>
              <td><?= $mine ? 'Ma source' : 'Partagée' ?></td>
              <td>
                <?php if ($mine): ?>
                  <div class="en-actions">
                    <a class="edit" href="source_edit.php?id=<?= (int) $en['id_energie'] ?>">Modifier</a>
                    <form method="post" action="source_delete.php" data-confirm="Voulez-vous vraiment supprimer la source « <?= e($en['nom_energie']) ?> » ?" data-confirm-label="Supprimer">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $en['id_energie'] ?>">
                      <button type="submit" class="delete">Supprimer</button>
                    </form>
                  </div>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($energies) === 0): ?>
            <tr><td colspan="5" class="en-empty">Aucune source d'énergie.</td></tr>
          <?php endif; ?>
        </table>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
