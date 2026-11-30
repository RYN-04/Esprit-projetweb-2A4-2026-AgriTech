<?php
// PAGE : catégories de matériel (admin) — liste avec le nombre de matériels (JOIN) + ajout

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Catégories de matériel - AgriTech';
$tab = 'categories';

$controller = new CategorieMaterielController();
$values = ['nom_categorie' => '', 'description' => ''];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($values['nom_categorie'], $values['description']);
        if (count($errors) === 0) {
            $description = $values['description'] === '' ? null : $values['description'];
            $controller->addCategorie(new CategorieMateriel(null, $values['nom_categorie'], $description));
            header('Location: categories.php?ok=ajoutee');
            exit;
        }
    }
}

$categories = $controller->listCategories();

[$message, $erreur] = matFlash(
    ['ajoutee' => 'Catégorie ajoutée.', 'modifiee' => 'Catégorie modifiée.', 'supprimee' => 'Catégorie supprimée.'],
    [
        'utilisee'    => 'Impossible de supprimer cette catégorie : du matériel l\'utilise encore. Déplacez ou supprimez ce matériel d\'abord.',
        'introuvable' => 'Catégorie introuvable.',
        'csrf'        => 'Requête invalide. Rechargez la page et réessayez.',
    ]
);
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

        <main>
          <div class="mat-head"><div><h1>Matériel agricole</h1><p>Les catégories classent le matériel de tous les agriculteurs. Une catégorie utilisée ne peut pas être supprimée.</p></div></div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

          <div class="mat-layout">
            <section class="mat-card">
              <h2>Ajouter une catégorie</h2>
              <form method="post" action="categories.php" novalidate data-materiel-form="categorie">
                <?= csrfField() ?>
                <label>Nom
                  <input type="text" name="nom_categorie" maxlength="<?= CategorieMaterielController::NOM_MAX ?>" placeholder="ex : Tracteurs" value="<?= e($values['nom_categorie']) ?>" class="<?= matInvalid($errors, 'nom_categorie') ?>">
                  <?= matError($errors, 'nom_categorie') ?>
                </label>
                <label>Description <span class="mat-hint">(facultatif, <?= CategorieMaterielController::DESCRIPTION_MAX ?> caractères max.)</span>
                  <textarea name="description" maxlength="<?= CategorieMaterielController::DESCRIPTION_MAX ?>" class="<?= matInvalid($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
                  <?= matError($errors, 'description') ?>
                </label>
                <div class="mat-buttons"><button type="submit">Ajouter</button></div>
              </form>
            </section>

            <div class="mat-table-wrap">
              <table class="mat-table">
                <tr><th>Catégorie</th><th>Description</th><th class="num">Matériels</th><th class="num">En panne</th><th>Actions</th></tr>
                <?php foreach ($categories as $c): ?>
                  <?php $used = (int) $c['nb_materiels'] > 0; ?>
                  <tr>
                    <td><strong><?= e($c['nom_categorie']) ?></strong></td>
                    <td><?= $c['description'] !== null && $c['description'] !== '' ? e($c['description']) : '<small>—</small>' ?></td>
                    <td class="num"><a href="materiels.php?id_categorie=<?= (int) $c['id_categorie'] ?>"><?= (int) $c['nb_materiels'] ?></a></td>
                    <td class="num"><?= (int) $c['nb_en_panne'] ?></td>
                    <td>
                      <div class="mat-actions">
                        <a class="edit" href="categorie_edit.php?id=<?= (int) $c['id_categorie'] ?>">Modifier</a>
                        <form method="post" action="categorie_delete.php" data-confirm="Voulez-vous vraiment supprimer la catégorie « <?= e($c['nom_categorie']) ?> » ?" data-confirm-label="Supprimer">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
                          <button type="submit" class="delete" <?= $used ? 'disabled title="Utilisée par ' . (int) $c['nb_materiels'] . ' matériel(s)"' : '' ?>>Supprimer</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (count($categories) === 0): ?>
                  <tr><td colspan="5" class="mat-empty">Aucune catégorie. Ajoutez-en une pour que les agriculteurs puissent enregistrer leur matériel.</td></tr>
                <?php endif; ?>
              </table>
            </div>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
