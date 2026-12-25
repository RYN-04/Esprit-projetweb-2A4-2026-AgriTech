<?php
declare(strict_types=1);

// PAGE : appelée par les serveurs de Stripe (pas par un navigateur) quand un paiement est terminé.
// Pas de session ni de CSRF : c'est la signature de Stripe qui prouve l'origine. Facultatif en local (voir docs/stripe.md) :
// sans webhook, le paiement est vérifié au retour et à chaque visite de « Mon solde ».

require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../../Controllers/SoldeController.php';
require_once __DIR__ . '/../../Controllers/StripeController.php';

$corps = (string) file_get_contents('php://input');
$stripe = new StripeController();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$stripe->signatureValide($corps, (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''))) {
    http_response_code(400);
    exit;
}

$evenement = json_decode($corps, true);
$types = ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'];
if (is_array($evenement) && in_array($evenement['type'] ?? '', $types, true)) {
    try {
        // l'état est relu auprès de Stripe : un ancien message arrivé en retard ne peut rien changer
        (new SoldeController())->traiterSession($stripe->lireSession((string) ($evenement['data']['object']['id'] ?? '')));
    } catch (Throwable $e) {
        error_log('AgriTech - webhook Stripe : ' . $e->getMessage());
        http_response_code(500); // Stripe renverra le message plus tard
        exit;
    }
}
http_response_code(200);
