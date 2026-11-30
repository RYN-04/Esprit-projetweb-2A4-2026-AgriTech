<?php
declare(strict_types=1);

// ENDPOINT : connexion par Face ID (réponse JSON, pas d'affichage)
// Reçoit le "descriptor" du visage calculé dans le navigateur (128 nombres), le compare aux visages enregistrés.

const ERREUR_JSON = true; // en cas d'erreur technique, errors.php répond en JSON
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/../Controllers/UserController.php';

header('Content-Type: application/json; charset=utf-8');

function reponse(bool $ok, string $message, string $redirect = ''): void
{
    echo json_encode(['ok' => $ok, 'message' => $message, 'redirect' => $redirect]);
    exit;
}

// Mêmes limites que login.php : 5 échecs => blocage de 5 minutes
const MAX_TENTATIVES = 5;
const DUREE_BLOCAGE = 300;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    reponse(false, 'Méthode non autorisée.');
}
if (isset($_SESSION['id_user'])) {
    reponse(true, 'Déjà connecté.', homeUrlForRole($_SESSION['role'] ?? ''));
}
if (!csrfCheck()) {
    http_response_code(400);
    reponse(false, 'Requête invalide. Rechargez la page et réessayez.');
}
if (($_SESSION['login_bloque_jusqua'] ?? 0) > time()) {
    $minutes = (int) ceil(($_SESSION['login_bloque_jusqua'] - time()) / 60);
    reponse(false, 'Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).');
}

$controller = new UserController();
$descriptor = $controller->parseFaceDescriptor((string) ($_POST['face_descriptor'] ?? ''));
if ($descriptor === null) {
    reponse(false, "Visage non reconnu comme valide. Réessayez.");
}

$user = $controller->findUserByFace($descriptor);

if ($user === null) {
    $_SESSION['login_echecs'] = ($_SESSION['login_echecs'] ?? 0) + 1;
    if ($_SESSION['login_echecs'] >= MAX_TENTATIVES) {
        $_SESSION['login_bloque_jusqua'] = time() + DUREE_BLOCAGE;
        $_SESSION['login_echecs'] = 0;
    }
    reponse(false, 'Visage non reconnu. Réessayez ou connectez-vous avec votre email.');
}
if ($user['statut'] !== 'actif') {
    reponse(false, 'Votre compte est désactivé. Contactez un administrateur.');
}

loginUser($user);
reponse(true, 'Bienvenue ' . $user['prenom'] . ' !', homeUrlForRole($user['role']));
