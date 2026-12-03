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
// RM10 / RM18 : un admin consulte la boutique mais n'a pas d'annonces et ne commande pas
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$nbNotifs = $isAdmin ? 0 : (new NotificationMaterielController())->countUnread($me);

// Pages réservées aux agriculteurs (annonces, commandes, notifications) : l'admin est renvoyé vers la boutique
function matRequireFarmer(bool $isAdmin): void
{
    if ($isAdmin) {
        header('Location: materiel.php?erreur=admin');
        exit;
    }
}
