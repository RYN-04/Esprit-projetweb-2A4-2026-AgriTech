<?php
declare(strict_types=1);

// Début commun des pages agriculteur du module Drones : session (toujours en premier),
// utilisateur connecté obligatoire, Controllers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/DroneController.php';
require_once __DIR__ . '/../../../Controllers/MissionDroneController.php';

require_once __DIR__ . '/mission_outils.php';

requireLogin();

// Valeurs utilisées par head.php / navbar.php
$basePath = '../';
$currentPage = 'drones';
// Le propriétaire vient toujours de la session, jamais d'un formulaire
$me = (int) $_SESSION['id_user'];

// Affiche du texte en sécurité (XSS)
function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}
