<?php
// PAGE : supprime une de mes missions (POST + CSRF, pas d'affichage, on redirige)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: drones.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: drones.php?erreur=csrf');
    exit;
}

$controller = new MissionDroneController();
$id = (int) ($_POST['id'] ?? 0);
// Seulement MA mission
if ($controller->getMissionById($id, $me) === null) {
    header('Location: drones.php?erreur=introuvable');
    exit;
}
$controller->deleteMission($id);
header('Location: drones.php?ok=supprimee');
exit;
