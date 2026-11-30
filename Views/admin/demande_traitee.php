<?php
// PAGE : marque une demande de fermeture de compte comme traitee (pas d'affichage, on redirige)

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../../Controllers/DemandeFermetureController.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfCheck()) {
    header('Location: dashboard.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    (new DemandeFermetureController())->markDone($id);
}
header('Location: dashboard.php?ok=demande_traitee');
exit;
