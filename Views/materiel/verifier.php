<?php
// PAGE : vérifier un QR code (caméra, image ou code saisi) — matériel réel ou non, contrat valide, annulé ou faux (RM24).
// L'image est lue dans le navigateur (qr.js) et n'est jamais envoyée : le serveur reçoit seulement le texte du QR code.

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/QrMaterielController.php';

$pageTitle = 'Vérifier un QR code - AgriTech';
$tab = 'verifier';

$contenu = '';
$errors = [];
$errorCsrf = '';
$resultat = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contenu = matParam($_POST, 'contenu');
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $qc = new QrMaterielController();
        $erreur = $qc->validateContenu($contenu);
        if ($erreur !== '') {
            $errors['contenu'] = $erreur;
        } else {
            $resultat = $qc->verifier($contenu);
        }
    }
}

$icones = ['valide' => 'check', 'attention' => 'alert', 'expire' => 'x', 'faux' => 'x'];
// Seul un code court est réaffiché dans le champ (pas le texte complet d'un QR code scanné)
$codeSaisi = mb_strlen($contenu) <= 40 && !str_contains($contenu, "\n") ? $contenu : '';
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="../assets/vendor/jsqr/jsQR.js?v=<?= @filemtime(__DIR__ . '/../assets/vendor/jsqr/jsQR.js') ?>" defer></script>
    <script src="qr.js?v=<?= @filemtime(__DIR__ . '/qr.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main">
      <div class="mat-head">
        <div>
          <p class="mat-eyebrow">Boutique de matériel</p>
          <h1>Vérifier un QR code</h1>
          <p>Vérifiez qu'un matériel est bien enregistré dans AgriTech, ou qu'un contrat d'achat ou de réservation est vrai.</p>
        </div>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <?php if ($resultat !== null): ?>
        <section class="mat-card mat-verdict <?= e($resultat['statut']) ?>" role="status" data-qr-result>
          <div class="mat-verdict-head">
            <span class="mat-verdict-icon"><?= matIcon($icones[$resultat['statut']]) ?></span>
            <div>
              <h2><?= e($resultat['titre']) ?></h2>
              <p><?= e($resultat['message']) ?></p>
            </div>
          </div>
          <?php if (count($resultat['differences']) > 0): ?>
            <div class="mat-table-wrap">
              <table class="mat-table mat-responsive">
                <thead><tr><th scope="col">Information</th><th scope="col">Dans le QR code</th><th scope="col">Dans AgriTech</th></tr></thead>
                <tbody>
                  <?php foreach ($resultat['differences'] as $label => [$qr, $officiel]): ?>
                    <tr>
                      <td class="mat-cell-title" data-label="Information"><strong><?= e($label) ?></strong></td>
                      <td data-label="Dans le QR code"><span><?= $qr === '' ? 'absent' : e($qr) ?></span></td>
                      <td data-label="Dans AgriTech"><strong><?= $officiel === '' ? 'absent' : e($officiel) ?></strong></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
          <?php if (count($resultat['details']) > 0): ?>
            <h3>Informations officielles</h3>
            <dl class="mat-dl">
              <?php foreach ($resultat['details'] as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?>
            </dl>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <section class="mat-card mat-scan" data-qr-scan>
        <h2><?= $resultat === null ? 'Scanner ou envoyer un QR code' : 'Vérifier un autre QR code' ?></h2>
        <div class="mat-scan-choices">
          <button type="button" data-qr-camera><?= matIcon('camera') ?>Scanner avec la caméra</button>
          <label class="button outline mat-scan-file">
            <?= matIcon('qr') ?>Choisir une image
            <input type="file" accept="image/*" data-qr-file>
          </label>
        </div>
        <div class="mat-scan-video" data-qr-video hidden>
          <video playsinline muted></video>
          <button type="button" class="outline" data-qr-stop>Arrêter la caméra</button>
        </div>
        <p class="mat-scan-status" data-qr-status role="status" aria-live="polite"></p>

        <form method="post" action="verifier.php" novalidate data-qr-form>
          <?= csrfField() ?>
          <label>Ou saisissez le code écrit sous le QR code
            <input type="text" name="contenu" autocomplete="off" spellcheck="false" placeholder="ABCD-1234-EFGH-5678" value="<?= e($codeSaisi) ?>" class="<?= matInvalid($errors, 'contenu') ?>">
            <?= matError($errors, 'contenu') ?>
          </label>
          <div class="mat-buttons"><button type="submit"><?= matIcon('shield') ?>Vérifier</button></div>
        </form>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
