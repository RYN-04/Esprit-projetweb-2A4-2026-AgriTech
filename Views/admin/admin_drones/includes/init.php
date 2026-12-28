<?php
declare(strict_types=1);

// Début commun des pages admin du module Drones : session (toujours en premier),
// rôle admin obligatoire, Controllers.
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../../Controllers/DroneController.php';
require_once __DIR__ . '/../../../../Controllers/MissionDroneController.php';

require_once __DIR__ . '/../../../drones/includes/mission_outils.php';

requireRole('admin');

$currentPage = 'drones';
$base = '../';

// Affiche du texte en sécurité (XSS)
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}
