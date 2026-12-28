<?php
declare(strict_types=1);

// Début commun des pages admin du module Forum : session (toujours en premier),
// rôle admin obligatoire (sinon login ou page 403), Controllers et helpers.
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../../Controllers/PublicationController.php';
require_once __DIR__ . '/../../../../Controllers/CommentaireController.php';
require_once __DIR__ . '/../../../../Controllers/ReactionController.php';
require_once __DIR__ . '/../../../forum/includes/helpers.php';

requireRole('admin');

$currentPage = 'forum';
$base = '../';
$uploadsUrl = '../../uploads/forum/'; // images, vues depuis Views/admin/admin_forum/
// Auteur = l'admin connecté (jamais choisi dans un formulaire)
$me = (int) $_SESSION['id_user'];
