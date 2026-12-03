<?php
// PAGE : supprime une de mes publications (POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forum.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: forum.php?erreur=csrf');
    exit;
}

$id = (int) forumParam($_POST, 'id');
// RF3 : l'auteur est dans la requête, rien n'est supprimé si ce n'est pas le mien (commentaires + image partent avec, RF7)
$done = (new PublicationController())->deletePublication($id, $me);
header('Location: forum.php?' . ($done ? 'ok=supprimee' : 'erreur=introuvable'));
exit;
