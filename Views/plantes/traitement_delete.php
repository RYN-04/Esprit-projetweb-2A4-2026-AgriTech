<?php
// PAGE : supprime un de mes traitements (POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: traitements.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: traitements.php?erreur=csrf');
    exit;
}

$controller = new PlanteController();
$id = (int) plParam($_POST, 'id');
$traitement = $controller->getTraitementById($id, $me); // RP3 : seulement les traitements de mes plantes
$done = $traitement !== null && $controller->deleteTraitement($id, $me);
header('Location: traitements.php?' . ($done ? 'id_plante=' . (int) $traitement['id_plante'] . '&ok=supprime' : 'erreur=introuvable'));
exit;
