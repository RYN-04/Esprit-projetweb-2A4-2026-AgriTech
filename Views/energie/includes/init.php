<?php
declare(strict_types=1);

// Début commun des pages agriculteur du module Énergie : session (toujours en premier),
// utilisateur connecté obligatoire, Controller et helpers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/EnergieController.php';
require_once __DIR__ . '/helpers.php';

requireLogin();
requireEnergieSchema(new EnergieController());
