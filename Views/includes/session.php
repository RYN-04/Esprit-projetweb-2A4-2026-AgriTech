<?php
declare(strict_types=1);

// Include this at the very top of every page (before any HTML), instead of session_start().
// It starts a secure session, applies the inactivity timeout and re-reads the logged-in user
// from the database, so a change made by an admin (role, status, deleted account) is applied
// at the next page load, without having to log out and in again.

require_once __DIR__ . '/errors.php'; // en premier : cache les erreurs techniques au visiteur
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../../Controllers/UserController.php';

// Cookie de session sécurisé : inaccessible au JavaScript (HttpOnly) et non envoyé par les sites tiers (SameSite)
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Déconnexion automatique après SESSION_TIMEOUT secondes d'inactivité
if (isset($_SESSION['id_user']) && isset($_SESSION['last_activity'])
    && time() - (int) $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['timeout'] = true; // login.php affichera un message
}

if (isset($_SESSION['id_user'])) {
    $currentUser = (new UserController())->getUserById($_SESSION['id_user']);

    if ($currentUser === null || $currentUser['statut'] !== 'actif') {
        // Account deleted or disabled: log the user out
        $_SESSION = [];
        session_destroy();
    } else {
        $_SESSION['last_activity'] = time();
        $_SESSION['nom'] = $currentUser['nom'];
        $_SESSION['prenom'] = $currentUser['prenom'];
        $_SESSION['role'] = $currentUser['role'];
        $_SESSION['photo'] = $currentUser['photo'] ?? null;
    }
}
