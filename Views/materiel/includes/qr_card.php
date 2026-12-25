<?php
// Carte « QR code d'un matériel » (site et espace administrateur). Variables attendues :
// $materiel (ligne de getMaterielById), $qrExportUrl ('' = pas de bouton de téléchargement).
require_once __DIR__ . '/../../../Controllers/QrMaterielController.php';
require_once __DIR__ . '/QrCode.php';

$qrController = new QrMaterielController();
$qrTexte = $qrController->texteMateriel($materiel);
?>
<?php if ($qrTexte === null): ?>
  <p class="alert error">Le QR code n'est pas disponible pour le moment.</p>
<?php else: ?>
  <figure class="mat-qr-card">
    <?= QrCode::encode($qrTexte)->svg('QR code de ' . $materiel['nom']) ?>
    <figcaption>
      <span class="mat-qr-code"><?= e($qrController->formatCode((string) $qrController->getCodeMateriel((int) $materiel['id_materiel']))) ?></span>
      <?php if ($qrExportUrl !== ''): ?>
        <a class="button" href="<?= e($qrExportUrl) ?>"><?= matIcon('download') ?>Télécharger l'image</a>
      <?php endif; ?>
    </figcaption>
  </figure>
<?php endif; ?>
