<?php
// PAGE : supprime une source d'énergie (pas d'affichage, on redirige à la fin)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: energies.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: energies.php?erreur=csrf');
    exit;
}

$controller = new EnergieController();
$id = (int) paramString($_POST, 'id');

if ($controller->getEnergieById($id) === null) {
    header('Location: energies.php?erreur=introuvable');
    exit;
}

// false = des enregistrements utilisent encore cette énergie (FK RESTRICT)
header('Location: energies.php?' . ($controller->deleteEnergie($id) ? 'ok=supprimee' : 'erreur=utilisee'));
exit;
