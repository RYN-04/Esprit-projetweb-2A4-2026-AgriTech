<?php
declare(strict_types=1);

// Début commun des pages agriculteur du module Plantes : session (toujours en premier),
// utilisateur connecté obligatoire, Controller et helpers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/PlanteController.php';
require_once __DIR__ . '/helpers.php';

requireLogin();

// Valeurs utilisées par head.php / navbar.php
$basePath = '../';
$currentPage = 'plantes';
// RP3 : le propriétaire vient toujours de la session, jamais d'un formulaire
$me = (int) $_SESSION['id_user'];
