<?php
// PAGE : supprime une plante et ses traitements (admin, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: plantes.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: plantes.php?erreur=csrf');
    exit;
}

$id = (int) plParam($_POST, 'id');
// null = admin ; les traitements partent avec la plante (RP9)
$done = (new PlanteController())->deletePlante($id, null);
header('Location: plantes.php?' . ($done ? 'ok=supprimee' : 'erreur=introuvable'));
exit;
