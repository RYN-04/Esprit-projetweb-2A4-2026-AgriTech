<?php
// PAGE : supprime une de mes annonces (POST + CSRF uniquement, puis redirection)

require_once __DIR__ . '/includes/init.php';
matRequireFarmer($isAdmin);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: mes_materiels.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: mes_materiels.php?erreur=csrf');
    exit;
}

$id = (int) matParam($_POST, 'id');
// RM6 : le propriétaire est dans la requête SQL ; RM17 : refusé si des réservations sont en cours
$result = (new MaterielController())->deleteMateriel($id, $me);
header('Location: mes_materiels.php?' . ($result === 'supprime' ? 'ok=supprime' : 'erreur=' . $result));
exit;
