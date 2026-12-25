<?php
// PAGE : supprime un utilisateur (pas d'affichage, on redirige a la fin)

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../../Controllers/CommandeMaterielController.php';

// Seul l'admin a le droit d'etre ici (sinon : login ou page 403)
requireRole('admin');

// On accepte seulement le formulaire du bouton "Supprimer" (POST)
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

// Regle : l'admin ne peut pas supprimer son propre compte
if ($id === (int) $_SESSION['id_user']) {
    header('Location: users.php?erreur=self');
    exit;
}

$controller = new UserController();

if ($controller->getUserById($id) === null) {
    header('Location: users.php?erreur=introuvable');
    exit;
}

// Regle RM25 : pas de suppression si l'utilisateur a des contrats de materiel (acheteur ou vendeur),
// sinon ses vrais contrats seraient indiques comme faux
if ((new CommandeMaterielController())->countContratsUtilisateur($id) > 0) {
    header('Location: users.php?erreur=contrats');
    exit;
}

// Regle RM32 : un compte qui a des points (solde, historique, reservation bloquee) n'est pas supprime non plus
if ((new SoldeController())->aDesPoints($id)) {
    header('Location: users.php?erreur=points');
    exit;
}

$controller->deleteUser($id);
header('Location: users.php?ok=supprime');
exit;
