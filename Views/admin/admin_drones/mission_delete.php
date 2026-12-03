<?php
// PAGE : supprime une mission (POST + CSRF, pas d'affichage, on redirige)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: missions.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: missions.php?erreur=csrf');
    exit;
}

(new MissionDroneController())->deleteMission((int) ($_POST['id'] ?? 0));
header('Location: missions.php?ok=supprimee');
exit;
