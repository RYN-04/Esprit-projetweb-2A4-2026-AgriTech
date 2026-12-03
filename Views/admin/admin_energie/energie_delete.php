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

$energie = $controller->getEnergieById($id);
if ($energie === null) {
    header('Location: energies.php?erreur=introuvable');
    exit;
}

// false = des enregistrements utilisent encore cette énergie (FK RESTRICT)
$done = $controller->deleteEnergie($id);
if ($done && $energie['id_user'] !== null) {
    $controller->notifyUser((int) $energie['id_user'], "L'administrateur a supprimé votre source d'énergie « " . $energie['nom_energie'] . " ».");
}
header('Location: energies.php?' . ($done ? 'ok=supprimee' : 'erreur=utilisee'));
exit;
