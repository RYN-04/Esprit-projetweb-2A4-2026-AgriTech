<?php
declare(strict_types=1);

// Début commun des pages Front Office du module Matériel (boutique) : session (toujours en premier),
// utilisateur connecté obligatoire, Controllers et helpers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/MaterielController.php';
require_once __DIR__ . '/../../../Controllers/CategorieMaterielController.php';
require_once __DIR__ . '/../../../Controllers/CommandeMaterielController.php';
require_once __DIR__ . '/../../../Controllers/NotificationMaterielController.php';
require_once __DIR__ . '/helpers.php';

requireLogin();

// Valeurs utilisées par head.php / navbar.php
$basePath = '../';
$currentPage = 'materiel';
// RM6 : le propriétaire / l'acheteur vient toujours de la session, jamais d'un formulaire
$me = (int) $_SESSION['id_user'];
// Dans le Front Office, un admin est un utilisateur comme les autres (annonces, achats, réservations, notifications).
// $isAdmin sert seulement à afficher le lien vers l'espace administrateur.
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$nbNotifs = (new NotificationMaterielController())->countUnread($me);
