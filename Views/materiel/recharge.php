<?php
// PAGE : ouvre un paiement Stripe pour recharger mon solde (POST + CSRF uniquement, puis redirection vers Stripe). RM27.
// Le montant est contrôlé ici ; les points ne sont crédités qu'au retour, après vérification auprès de Stripe (RM28).

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/StripeController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: solde.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: solde.php?erreur=csrf');
    exit;
}

$sc = new SoldeController();
$stripe = new StripeController();
$euros = $sc->parseEuros(matParam($_POST, 'euros'));
if ($euros === null) {
    header('Location: solde.php?erreur=montant');
    exit;
}
if (!$stripe->estConfigure()) {
    header('Location: solde.php?erreur=stripe');
    exit;
}

// Adresse complète de ce site, pour revenir ici après le paiement
$hote = (string) ($_SERVER['HTTP_HOST'] ?? '');
if (preg_match('/^[a-z0-9.\-]+(:\d{1,5})?$/i', $hote) !== 1) {
    header('Location: solde.php?erreur=stripe');
    exit;
}
$site = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $hote . str_replace('%2F', '/', rawurlencode(rawurldecode(appBase()))) . '/Views/materiel/';

$idRecharge = $sc->creerRecharge($me, $euros);
try {
    $session = $stripe->creerSession(
        $idRecharge,
        $euros,
        (float) ($euros * SoldeController::POINTS_PAR_EURO),
        (string) $currentUser['email'],
        $site . 'recharge_retour.php?session_id={CHECKOUT_SESSION_ID}', // Stripe remplace {CHECKOUT_SESSION_ID}
        $site . 'solde.php?erreur=annulee'
    );
    if (!isset($session['id'], $session['url'])) {
        throw new RuntimeException('Réponse Stripe sans adresse de paiement');
    }
    $sc->attacherSession($idRecharge, (string) $session['id']);
} catch (RuntimeException $e) {
    error_log('AgriTech - Stripe : ' . $e->getMessage());
    $sc->abandonner($idRecharge);
    header('Location: solde.php?erreur=stripe');
    exit;
}
header('Location: ' . $session['url'], true, 303);
exit;
