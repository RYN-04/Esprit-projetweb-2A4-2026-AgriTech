<?php
// PAGE : supprime un enregistrement (pas d'affichage, on redirige à la fin)

require_once __DIR__ . '/includes/init.php';

// Seul le formulaire du bouton "Supprimer" (POST) est accepté
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: installations.php');
    exit;
}

if (!csrfCheck()) {
    header('Location: installations.php?erreur=csrf');
    exit;
}

$id = (int) paramString($_POST, 'id');

// Le propriétaire est dans la requête SQL : on ne peut supprimer que ses propres données
$done = (new EnergieController())->deleteRecord($id, (int) $_SESSION['id_user']);
header('Location: installations.php?' . ($done ? 'ok=supprime' : 'erreur=introuvable'));
exit;
