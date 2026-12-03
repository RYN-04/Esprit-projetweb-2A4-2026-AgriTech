<?php
// PAGE : supprime un drone (POST + CSRF, pas d'affichage, on redirige)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: drones.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: drones.php?erreur=csrf');
    exit;
}

// Règle : un drone qui a des missions ne peut pas être supprimé ('utilise')
$resultat = (new DroneController())->deleteDrone((int) ($_POST['id'] ?? 0));
header('Location: drones.php?' . ($resultat === 'supprime' ? 'ok=supprime' : 'erreur=' . $resultat));
exit;
