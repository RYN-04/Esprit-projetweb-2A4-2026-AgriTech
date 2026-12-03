<?php
// PAGE : supprime un traitement (admin, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: traitements.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: traitements.php?erreur=csrf');
    exit;
}

$id = (int) plParam($_POST, 'id');
// null = admin : pas de contrôle du propriétaire
$done = (new PlanteController())->deleteTraitement($id, null);
header('Location: traitements.php?' . ($done ? 'ok=supprime' : 'erreur=introuvable'));
exit;
