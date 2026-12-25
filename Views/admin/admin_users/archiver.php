<?php
// PAGE : archive ou restaure un compte (pas d'affichage, on redirige a la fin)
// Archive = desactive et cache de la liste ; ses donnees et ses contrats sont gardes (RM26)

require_once __DIR__ . '/../../includes/session.php';

// Seul l'admin a le droit d'etre ici (sinon : login ou page 403)
requireRole('admin');

// On accepte seulement le formulaire du bouton "Archiver" / "Restaurer" (POST)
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
$archiver = ($_POST['action'] ?? '') !== 'restaurer';

// Regle : l'admin ne peut pas archiver son propre compte
if ($id === (int) $_SESSION['id_user']) {
    header('Location: users.php?erreur=self_archive');
    exit;
}

$controller = new UserController();

if ($controller->getUserById($id) === null) {
    header('Location: users.php?erreur=introuvable');
    exit;
}

$controller->archiverUser($id, $archiver);
header('Location: users.php?ok=' . ($archiver ? 'archive' : 'restaure'));
exit;
