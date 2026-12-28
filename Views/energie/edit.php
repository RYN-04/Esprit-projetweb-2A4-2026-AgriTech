<?php
// PAGE : modifier une production / consommation (agriculteur : uniquement les siennes)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Modifier un enregistrement - AgriTech';
$currentPage = 'energie';
$basePath = '../';

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
$energies = $controller->listEnergies($me); // sources partagées + les miennes

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int) paramString($isPost ? $_POST : $_GET, 'id');

// Un enregistrement qui n'est pas à moi est traité comme introuvable
$record = $controller->getRecordForUser($id, $me);
if ($record === null) {
    header('Location: installations.php?erreur=introuvable');
    exit;
}

$values = [
    'type_operation' => $record['type_operation'],
    'id_energie'     => (string) $record['id_energie'],
    'quantite'       => number_format((float) $record['quantite'], 2, '.', ''),
    'date_operation' => $record['date_operation'],
];
$errors = [];
$errorCsrf = '';

if ($isPost) {
    foreach ($values as $name => $old) {
        $values[$name] = paramString($_POST, $name);
    }

    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validateRecord($me, $values['type_operation'], (int) $values['id_energie'], $values['quantite'], $values['date_operation']);
        if (count($errors) === 0) {
            $avant = $controller->getEtatLimite($me);
            $done = $controller->updateRecord(new ProductionConsommation(
                $id,
                $me,
                (int) $values['id_energie'],
                $values['type_operation'],
                (float) $controller->parseQuantite($values['quantite']),
                $values['date_operation']
            ), $id, $me);
            $controller->alerterLimite($me, $avant);
            header('Location: installations.php?' . ($done ? 'ok=modifie' : 'erreur=introuvable'));
            exit;
        }
    }
}

$action = 'edit.php';
$submitLabel = 'Enregistrer';
$idHidden = $id;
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
      <div class="en-head"><div><h1>Modifier un enregistrement</h1><p>Corrigez les informations de cette opération.</p></div></div>
      <section class="en-card">
        <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
        <?php require __DIR__ . '/includes/record_form.php'; ?>
      </section>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
