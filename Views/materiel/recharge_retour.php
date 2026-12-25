<?php
// PAGE : retour de Stripe après le paiement. L'adresse ne prouve rien : l'état du paiement est relu auprès de Stripe,
// et la recharge doit appartenir à l'utilisateur connecté. Recharger cette page ne crédite pas deux fois (RM28).

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/StripeController.php';

$sc = new SoldeController();
$session = matParam($_GET, 'session_id');
$recharge = $session === '' ? null : $sc->getRechargeBySession($session);
if ($recharge === null || (int) $recharge['id_user'] !== $me) {
    header('Location: solde.php?erreur=introuvable');
    exit;
}
$etat = $recharge['statut'];
if ($etat !== 'payee') {
    try {
        $etat = $sc->traiterSession((new StripeController())->lireSession($session));
    } catch (RuntimeException $e) {
        error_log('AgriTech - Stripe : ' . $e->getMessage());
        $etat = 'en_attente'; // solde.php vérifiera de nouveau
    }
}
$retour = ['payee' => 'ok=recharge', 'en_attente' => 'ok=attente', 'abandonnee' => 'erreur=annulee'];
header('Location: solde.php?' . ($retour[$etat] ?? 'erreur=stripe'));
exit;
