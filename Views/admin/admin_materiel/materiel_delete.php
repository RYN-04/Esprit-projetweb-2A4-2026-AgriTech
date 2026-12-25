<?php
// PAGE : supprime un matériel (admin : n'importe lequel, POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: materiels.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: materiels.php?erreur=csrf');
    exit;
}

$id = (int) matParam($_POST, 'id');
// RM17 : refusé tant que des réservations sont en cours ; RM25 : refusé si des contrats existent
$result = (new MaterielController())->deleteMateriel($id);
header('Location: materiels.php?' . ($result === 'supprime' ? 'ok=supprime' : 'erreur=' . $result));
exit;
