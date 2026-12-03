<?php
// PAGE : supprime un commentaire (admin, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: commentaires.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: commentaires.php?erreur=csrf');
    exit;
}

$id = (int) forumParam($_POST, 'id');
// null = admin (modère tout)
$done = (new CommentaireController())->deleteCommentaire($id, null);
header('Location: commentaires.php?' . ($done ? 'ok=supprime' : 'erreur=introuvable'));
exit;
