<?php
declare(strict_types=1);

// Helpers de sécurité partagés (inclus par session.php, donc disponibles dans toutes les pages) :
//   - CSRF  : csrfField() dans le formulaire, csrfCheck() dans le traitement POST
//   - accès : requireLogin(), requireRole('admin')
//   - URLs  : appBase(), loginUrl()

// Durée d'inactivité maximale avant déconnexion automatique (en secondes)
const SESSION_TIMEOUT = 1800; // 30 minutes

// Chemin web de la racine du projet (ex: "/web/AgriTech"), calculé depuis l'URL de la page courante
function appBase(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($dir, '/Views');
    $base = ($pos === false) ? $dir : substr($dir, 0, $pos);
    return rtrim($base, '/');
}

function loginUrl(): string
{
    return appBase() . '/Views/login.php';
}

// ---------- CSRF ----------

// Un jeton par session (même clé "csrf" que profile.php)
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Champ caché à mettre dans chaque formulaire POST
function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

// À appeler au début du traitement d'un POST : true si le jeton est valide
function csrfCheck(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && hash_equals(csrfToken(), $sent);
}

// ---------- Accès aux pages ----------

// Visiteur non connecté -> page de connexion
function requireLogin(): void
{
    if (!isset($_SESSION['id_user'])) {
        header('Location: ' . loginUrl());
        exit;
    }
}

// Connecté mais mauvais rôle -> page 403
function requireRole(string $role): void
{
    requireLogin();
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . appBase() . '/Views/403.php');
        exit;
    }
}

// Page d'accueil selon le rôle (utilisée après le login ou si on ouvre login/register déjà connecté)
function homeUrlForRole(string $role): string
{
    return $role === 'admin'
        ? appBase() . '/Views/admin/dashboard.php'
        : appBase() . '/index.php';
}

// ---------- Connexion ----------

// Ouvre la session d'un utilisateur déjà vérifié (mot de passe OU Face ID). Utilisée par login.php et login_face.php.
function loginUser(array $user): void
{
    session_regenerate_id(true); // nouvel id après connexion (anti fixation de session)
    unset($_SESSION['login_echecs'], $_SESSION['login_bloque_jusqua']);
    $_SESSION['id_user'] = (int) $user['id_user'];
    $_SESSION['nom'] = $user['nom'];
    $_SESSION['prenom'] = $user['prenom'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['photo'] = $user['photo'] ?? null;
    $_SESSION['last_activity'] = time();
}
