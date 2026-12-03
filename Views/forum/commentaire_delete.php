<?php
// PAGE : supprime un de mes commentaires (POST + CSRF uniquement, puis redirection)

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
$controller = new CommentaireController();
$commentaire = $controller->getCommentaireForUser($id, $me); // RC3 : seulement le mien
if ($commentaire === null) {
    header('Location: forum.php?erreur=introuvable');
    exit;
}
$controller->deleteCommentaire($id, $me);
header('Location: publication.php?id=' . (int) $commentaire['id_publication'] . '&ok=supprime');
exit;
