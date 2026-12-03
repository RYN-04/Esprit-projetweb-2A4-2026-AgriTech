<?php
// PAGE : supprime une publication (admin, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: publications.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: publications.php?erreur=csrf');
    exit;
}

$id = (int) forumParam($_POST, 'id');
// null = admin ; les commentaires et l'image partent avec la publication (RF7)
$done = (new PublicationController())->deletePublication($id, null);
header('Location: publications.php?' . ($done ? 'ok=supprimee' : 'erreur=introuvable'));
exit;
