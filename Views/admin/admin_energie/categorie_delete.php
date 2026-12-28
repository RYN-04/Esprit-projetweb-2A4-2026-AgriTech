<?php
// PAGE : supprime une catégorie d'énergie (pas d'affichage, on redirige à la fin)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: categories.php?erreur=csrf');
    exit;
}

$controller = new EnergieController();
$id = (int) paramString($_POST, 'id');

if ($controller->getCategorieById($id) === null) {
    header('Location: categories.php?erreur=introuvable');
    exit;
}

// false = des sources utilisent encore cette catégorie (FK RESTRICT)
header('Location: categories.php?' . ($controller->deleteCategorie($id) ? 'ok=supprimee' : 'erreur=utilisee'));
exit;
