<?php
// PAGE : supprime un de mes matériels (POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: materiel.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: materiel.php?erreur=csrf');
    exit;
}

$id = (int) matParam($_POST, 'id');
// RM6 : le propriétaire est dans la requête SQL, rien n'est supprimé si ce n'est pas le mien
$done = (new MaterielController())->deleteMateriel($id, $me);
header('Location: materiel.php?' . ($done ? 'ok=supprime' : 'erreur=introuvable'));
exit;
