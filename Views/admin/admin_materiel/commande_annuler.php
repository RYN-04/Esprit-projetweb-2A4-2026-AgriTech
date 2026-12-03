<?php
// PAGE : l'admin annule une réservation en cours (POST + CSRF uniquement, puis redirection).
// RM16 : stock rendu au vendeur, vendeur et acheteur prévenus.

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: commandes.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: commandes.php?erreur=csrf');
    exit;
}

$result = (new CommandeMaterielController())->annulerReservation((int) matParam($_POST, 'id'), null);
header('Location: commandes.php?' . ($result === 'annulee' ? 'ok=annulee' : 'erreur=' . $result));
exit;
