<?php
// PAGE : le vendeur répond à une réservation reçue (POST + CSRF uniquement, puis redirection) :
// accepter (-> confirmée), refuser (-> refusée, stock rendu), rendu (-> terminée, stock rendu). RM19 / RM20.
// Le vendeur (propriétaire du matériel) est dans la requête SQL : impossible d'agir sur la réservation d'un autre.

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: commandes.php?vue=recues');
    exit;
}
if (!csrfCheck()) {
    header('Location: commandes.php?vue=recues&erreur=csrf');
    exit;
}

$result = (new CommandeMaterielController())->repondreReservation(
    (int) matParam($_POST, 'id'),
    $me,
    matParam($_POST, 'action')
);
$ok = in_array($result, ['confirmee', 'refusee', 'terminee'], true);
header('Location: commandes.php?vue=recues&' . ($ok ? 'ok=' : 'erreur=') . $result);
exit;
