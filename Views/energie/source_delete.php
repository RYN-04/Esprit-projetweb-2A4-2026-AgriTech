<?php
// PAGE : supprime une de mes sources d'énergie (pas d'affichage, on redirige à la fin)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sources.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: sources.php?erreur=csrf');
    exit;
}

$controller = new EnergieController();
$me = (int) $_SESSION['id_user'];
$id = (int) paramString($_POST, 'id');

if ($controller->getEnergieOwned($id, $me) === null) {
    header('Location: sources.php?erreur=introuvable');
    exit;
}

// Le propriétaire est dans la requête SQL. false = des enregistrements utilisent encore cette source (FK RESTRICT)
header('Location: sources.php?' . ($controller->deleteEnergie($id, $me) ? 'ok=supprimee' : 'erreur=utilisee'));
exit;
