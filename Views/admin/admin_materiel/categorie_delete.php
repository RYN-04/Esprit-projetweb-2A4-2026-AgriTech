<?php
// PAGE : supprime une catégorie de matériel (admin, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: categories.php?erreur=csrf');
    exit;
}

$id = (int) matParam($_POST, 'id');
// RM2 : 'utilisee' si du matériel est encore dans cette catégorie
$result = (new CategorieMaterielController())->deleteCategorie($id);
header('Location: categories.php?' . ($result === 'supprimee' ? 'ok=supprimee' : 'erreur=' . $result));
exit;
