<?php
// Rapport PDF d'une mission : son propriétaire ou un admin.

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Services/RapportMissionPdf.php';

$mission = (new MissionDroneController())->getDetail((int) ($_GET['id'] ?? 0), $_SESSION['role'] === 'admin' ? 0 : $me);
if ($mission === null) {
    header('Location: drones.php?erreur=introuvable');
    exit;
}
$pdf = RapportMissionPdf::rapport($mission);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="mission-' . (int) $mission['id_mission'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: no-store');
echo $pdf;
