<?php
// PAGE : QR code d'un matériel (admin, ?id=<matériel>) — affichage et téléchargement en image (RM22).

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../../Controllers/QrMaterielController.php';

$materiel = (new MaterielController())->getMaterielById((int) matParam($_GET, 'id'));
if ($materiel === null) {
    header('Location: materiels.php?erreur=introuvable');
    exit;
}

$pageTitle = 'QR code du matériel - AgriTech';
$tab = 'materiels';
$qrExportUrl = '../../materiel/qr_export.php?id=' . (int) $materiel['id_materiel'];
$details = (new QrMaterielController())->detailsMateriel($materiel);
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

        <main class="mat-admin">
          <a class="mat-back" href="materiels.php"><?= matIcon('back') ?>Retour aux annonces</a>
          <div class="mat-head">
            <div>
              <p class="mat-eyebrow">QR code du matériel</p>
              <h1><?= e($materiel['nom']) ?></h1>
            </div>
          </div>
          <div class="mat-order">
            <section class="mat-card" aria-label="QR code"><?php require __DIR__ . '/../../materiel/includes/qr_card.php'; ?></section>
            <section class="mat-card">
              <h2>Informations contenues dans le QR code</h2>
              <dl class="mat-dl">
                <?php foreach ($details as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?>
              </dl>
            </section>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
