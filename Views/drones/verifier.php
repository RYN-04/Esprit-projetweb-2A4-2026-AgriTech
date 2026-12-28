<?php
// PAGE : vérifier un rapport de mission avec son code (ou le texte du QR code)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Vérifier un rapport - AgriTech';
$onglet = 'verifier';

$saisie = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
$mission = null;
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new MissionDroneController();
    $limite = $_SESSION['role'] === 'admin' ? 0 : $me;
    preg_match('/[0-9a-f]{16}\s*$/i', $saisie, $trouve);
    if (!csrfCheck()) {
        $message = 'Requête invalide. Rechargez la page et réessayez.';
    } elseif (!$trouve) {
        $message = 'Le code contient 16 caractères (chiffres et lettres de a à f).';
    } else {
        $id = $controller->getIdParCode(strtolower(trim($trouve[0])), $limite);
        $mission = $id === null ? null : $controller->getDetail($id, $limite);
        $message = $mission === null ? 'Aucun rapport à votre nom ne correspond à ce code.' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head><?php require __DIR__ . '/includes/head.php'; ?></head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="container drone-main">
      <h1>Vérifier un rapport</h1>
      <?php require __DIR__ . '/includes/onglets.php'; ?>
      <section class="drone-card" style="max-width:560px">
        <?php if ($message !== '') { ?><p class="alert error"><?= e($message) ?></p><?php } ?>
        <?php if ($mission !== null) { ?>
          <p class="alert success">Rapport authentique. Comparez avec le document :</p>
          <p><?= e($mission['prenom'] . ' ' . $mission['nom']) ?> — <?= e(date('d/m/Y', strtotime($mission['date_mission']))) ?><br>
             <?= e($mission['zone'] . ' — ' . $mission['nom_drone'] . ' — ' . $mission['type_mission'] . ' — ' . $mission['statut']) ?></p>
        <?php } ?>
        <form method="post" action="verifier.php" novalidate data-validate>
          <?= csrfField() ?>
          <label>Code de vérification
            <input type="text" name="code" value="<?= e($saisie) ?>" data-required data-min="16" data-max="80" data-label="Le code">
          </label>
          <div class="drone-buttons"><button type="submit">Vérifier</button></div>
        </form>
      </section>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
