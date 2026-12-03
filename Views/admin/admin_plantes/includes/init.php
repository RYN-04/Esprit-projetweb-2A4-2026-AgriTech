<?php
declare(strict_types=1);

// Début commun des pages admin du module Plantes : session (toujours en premier),
// rôle admin obligatoire (sinon login ou page 403), Controller et helpers.
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../../Controllers/PlanteController.php';
require_once __DIR__ . '/../../../plantes/includes/helpers.php';

requireRole('admin');

$currentPage = 'plantes';
$base = '../';
