<?php
declare(strict_types=1);

// Début commun des pages agriculteur du module Forum : session (toujours en premier),
// utilisateur connecté obligatoire, Controllers et helpers.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/PublicationController.php';
require_once __DIR__ . '/../../../Controllers/CommentaireController.php';
require_once __DIR__ . '/../../../Controllers/ReactionController.php';
require_once __DIR__ . '/helpers.php';

requireLogin();

// Valeurs utilisées par head.php / navbar.php
$basePath = '../';
$currentPage = 'forum';
$uploadsUrl = '../uploads/forum/'; // dossier des images, vu depuis Views/forum/
// RF3 : l'auteur vient toujours de la session, jamais d'un formulaire
$me = (int) $_SESSION['id_user'];
