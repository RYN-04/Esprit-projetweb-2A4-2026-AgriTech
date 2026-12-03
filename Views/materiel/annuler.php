<?php
// PAGE : annule une de mes réservations (POST + CSRF uniquement, puis redirection). RM16 : réservation en cours,
// date non passée, l'acheteur est dans la requête SQL ; le stock est rendu et le vendeur prévenu.

require_once __DIR__ . '/includes/init.php';
matRequireFarmer($isAdmin);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: commandes.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: commandes.php?erreur=csrf');
    exit;
}

$result = (new CommandeMaterielController())->annulerReservation((int) matParam($_POST, 'id'), $me);
header('Location: commandes.php?' . ($result === 'annulee' ? 'ok=annulee' : 'erreur=' . $result));
exit;
