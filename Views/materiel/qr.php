<?php
// PAGE : QR code d'un matériel et ses informations (?id=<matériel>) — visible par les clients et par le vendeur (RM21).
// Le téléchargement en image est réservé au vendeur et à l'admin (RM22, contrôlé dans qr_export.php).

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/QrMaterielController.php';

$mc = new MaterielController();
$materiel = $mc->getMaterielById((int) matParam($_GET, 'id'));
$estVendeur = $materiel !== null && (int) $materiel['id_user'] === $me;
// Comme dans la boutique : une annonce archivée ou d'un compte désactivé est cachée aux clients
if ($materiel === null || (($materiel['statut_user'] !== 'actif' || (int) $materiel['archive'] === 1) && !$estVendeur && !$isAdmin)) {
    header('Location: materiel.php?erreur=introuvable');
    exit;
}

$id = (int) $materiel['id_materiel'];
$pageTitle = 'QR code - AgriTech';
$tab = $estVendeur ? 'annonces' : 'boutique';
$qrExportUrl = $estVendeur || $isAdmin ? 'qr_export.php?id=' . $id : '';
$details = (new QrMaterielController())->detailsMateriel($materiel);
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main mat-edit">
      <a class="mat-back" href="<?= $estVendeur ? 'mes_materiels.php' : 'materiel.php' ?>"><?= matIcon('back') ?><?= $estVendeur ? 'Retour à mes annonces' : 'Retour à la boutique' ?></a>
      <div class="mat-head">
        <div>
          <p class="mat-eyebrow">QR code du matériel</p>
          <h1><?= e($materiel['nom']) ?></h1>
          <p><?= $estVendeur ? 'Imprimez ce QR code et collez-le sur votre matériel : un client peut le scanner pour vérifier votre annonce.' : 'Ce QR code contient les informations de l\'annonce. Il permet de vérifier que le matériel est bien enregistré dans AgriTech.' ?></p>
        </div>
      </div>

      <div class="mat-order">
        <section class="mat-card" aria-label="QR code"><?php require __DIR__ . '/includes/qr_card.php'; ?></section>
        <section class="mat-card">
          <h2>Informations contenues dans le QR code</h2>
          <dl class="mat-dl">
            <?php foreach ($details as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?>
          </dl>
          <div class="mat-buttons mat-qr-buttons">
            <?php if (!$estVendeur && $mc->estDisponible($materiel)): ?><a class="button" href="commander.php?id=<?= $id ?>"><?= matIcon('cart') ?>Commander</a><?php endif; ?>
            <a class="button outline" href="verifier.php"><?= matIcon('shield') ?>Vérifier un QR code</a>
          </div>
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
