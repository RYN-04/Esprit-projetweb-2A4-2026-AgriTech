<?php
// PAGE : supprime une de mes plantes et ses traitements (POST + CSRF uniquement, puis redirection)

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
// RP3 : le propriétaire est contrôlé dans le Controller, rien n'est supprimé si ce n'est pas la mienne
$done = (new PlanteController())->deletePlante($id, $me);
header('Location: plantes.php?' . ($done ? 'ok=supprimee' : 'erreur=introuvable'));
exit;
