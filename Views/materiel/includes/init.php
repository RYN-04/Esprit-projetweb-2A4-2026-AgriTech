<?php
declare(strict_types=1);

// Début commun des pages agriculteur du module Matériel : session (toujours en premier),
// utilisateur connecté obligatoire, Controllers et helpers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/MaterielController.php';
require_once __DIR__ . '/../../../Controllers/CategorieMaterielController.php';
require_once __DIR__ . '/helpers.php';

requireLogin();

// Valeurs utilisées par head.php / navbar.php
$basePath = '../';
$currentPage = 'materiel';
// RM6 : le propriétaire vient toujours de la session, jamais d'un formulaire
$me = (int) $_SESSION['id_user'];
