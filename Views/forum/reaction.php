<?php
// PAGE : réagir à une publication (POST + CSRF uniquement, puis retour sur la publication)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forum.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: forum.php?erreur=csrf');
    exit;
}

$controller = new ReactionController();
$idPublication = (int) forumParam($_POST, 'id_publication');
$type = forumParam($_POST, 'type');

// RR1 + RR2 : type connu et publication existante
if (count($controller->validate($idPublication, $type)) > 0) {
    header('Location: forum.php?erreur=introuvable');
    exit;
}
// L'utilisateur vient toujours de la session (jamais d'un formulaire)
try {
    $controller->toggle(new Reaction($idPublication, $me, $type));
} catch (PDOException $e) {
    error_log('AgriTech - réaction : ' . $e->getMessage());
    header('Location: forum.php?erreur=reaction'); // table Reaction absente : voir migration_forum_reactions.sql
    exit;
}

// Retour à l'endroit d'où vient le clic (liste ou page de la publication), à la même publication
if (forumParam($_POST, 'retour') === 'publication') {
    header('Location: publication.php?id=' . $idPublication . '#pub-' . $idPublication);
} else {
    header('Location: forum.php#pub-' . $idPublication);
}
exit;
