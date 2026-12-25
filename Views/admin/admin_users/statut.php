<?php
// PAGE : active ou desactive un compte (pas d'affichage, on redirige a la fin)

require_once __DIR__ . '/../../includes/session.php';

// Seul l'admin a le droit d'etre ici (sinon : login ou page 403)
requireRole('admin');

// On accepte seulement le formulaire du bouton "Activer" / "Desactiver" (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

// Jeton CSRF obligatoire
if (!csrfCheck()) {
    header('Location: users.php?erreur=csrf');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

// Regle : l'admin ne peut pas desactiver son propre compte
if ($id === (int) $_SESSION['id_user']) {
    header('Location: users.php?erreur=self_statut');
    exit;
}

$controller = new UserController();
$user = $controller->getUserById($id);

if ($user === null) {
    header('Location: users.php?erreur=introuvable');
    exit;
}

// Un compte archive doit d'abord etre restaure
if ((int) $user['archive'] === 1) {
    header('Location: users.php?statut=archive&erreur=archive');
    exit;
}

// On inverse le statut actuel
$nouveau = ($user['statut'] === 'actif') ? 'inactif' : 'actif';
$controller->updateStatut($id, $nouveau);

header('Location: users.php?ok=' . ($nouveau === 'actif' ? 'active' : 'desactive'));
exit;
