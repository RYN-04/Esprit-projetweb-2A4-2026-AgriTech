<?php
// PAGE : ajouter une production / consommation (agriculteur)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Nouvel enregistrement - AgriTech';
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
$energies = $controller->listEnergies($me); // sources partagées + les miennes

$values = ['type_operation' => '', 'id_energie' => '', 'quantite' => '', 'date_operation' => date('Y-m-d')];
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $name => $default) {
        $values[$name] = paramString($_POST, $name);
    }

    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateRecord($me, $values['type_operation'], (int) $values['id_energie'], $values['quantite'], $values['date_operation']);
        if (count($errors) === 0) {
            $avant = $controller->getEtatLimite($me);
            $controller->addRecord(new ProductionConsommation(
                null,
                $me,                                                 // le propriétaire vient de la session, jamais du formulaire
                (int) $values['id_energie'],
                $values['type_operation'],
                (float) $controller->parseQuantite($values['quantite']),
                $values['date_operation']
            ));
            $controller->alerterLimite($me, $avant);
            header('Location: installations.php?ok=ajoute');
            exit;
        }
    }
}

$action = 'add.php';
$submitLabel = 'Ajouter';
$idHidden = null;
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

    <main class="container en-main en-form-page">
      <div class="en-head"><div><h1>Nouvel enregistrement</h1><p>Enregistrez une production ou une consommation d'énergie.</p></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/record_form.php'; ?>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
