<?php
// PAGE : enregistre la révision d'un drone (POST + CSRF)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfCheck()) {
    header('Location: drones.php?erreur=csrf');
    exit;
}
$ok = (new DroneController())->reviser((int) ($_POST['id'] ?? 0));
header('Location: drones.php?' . ($ok ? 'ok=revise' : 'erreur=introuvable'));
exit;
