<?php
declare(strict_types=1);

// Début commun des pages admin du module Matériel : session (toujours en premier),
// rôle admin obligatoire (sinon login ou page 403), Controllers et helpers.
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../../Controllers/MaterielController.php';
require_once __DIR__ . '/../../../../Controllers/CategorieMaterielController.php';
require_once __DIR__ . '/../../../../Controllers/CommandeMaterielController.php';
require_once __DIR__ . '/../../../materiel/includes/helpers.php';

requireRole('admin');

$currentPage = 'materiel';
$base = '../';
