<?php
declare(strict_types=1);

// Calls to the Stripe API (Checkout) with cURL, without library. No SQL here: see SoldeController.
// The test key is read from stripe.php (shared by the team), or from stripe.local.php if a member has their own. Test keys only.
// Card numbers never reach AgriTech: the user types them on Stripe's own page.
class StripeController
{
    private const VERSION = '2026-12-16.endive'; // API version the code was written for
    private const TOLERANCE = 300;               // webhook: maximum age of a signature, in seconds

    private string $cle;
    private string $secretWebhook;
    private string $api;

    // $config is only given by the tests; the application reads stripe.local.php, otherwise stripe.php
    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $racine = __DIR__ . '/../';
            $fichier = is_file($racine . 'stripe.local.php') ? $racine . 'stripe.local.php' : $racine . 'stripe.php';
            $config = is_file($fichier) ? (array) require $fichier : [];
        }
        $this->cle = trim((string) ($config['secret_key'] ?? ''));
        $this->secretWebhook = trim((string) ($config['webhook_secret'] ?? ''));
        $this->api = rtrim((string) ($config['api'] ?? 'https://api.stripe.com'), '/');
    }

    // A live key is refused on purpose: this project must never take a real payment
    public function estConfigure(): bool
    {
        return preg_match('/^(sk|rk)_test_\w+$/', $this->cle) === 1;
    }

    // Opens a payment page for a top-up. Returns the Checkout Session (id, url...). Throws RuntimeException if Stripe refuses.
    public function creerSession(int $idRecharge, int $euros, float $points, string $email, string $urlRetour, string $urlAnnulation): array
    {
        return $this->appel('POST', '/v1/checkout/sessions', [
            'mode'                 => 'payment',
            'allowed_payment_method_types' => ['card'], // instant payments only
            'client_reference_id'  => (string) $idRecharge,
            'customer_email'       => $email,
            'locale'               => 'fr',
            'success_url'          => $urlRetour,
            'cancel_url'           => $urlAnnulation,
            'line_items'           => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => 'eur',
                    'unit_amount'  => $euros * 100, // centimes
                    'product_data' => ['name' => 'Recharge AgriTech : ' . number_format($points, 0, ',', ' ') . ' points'],
                ],
            ]],
        ], 'recharge-' . $idRecharge . '-' . bin2hex(random_bytes(8)));
    }

    public function lireSession(string $id): array
    {
        if (preg_match('/^cs_\w{1,250}$/', $id) !== 1) {
            throw new RuntimeException('Identifiant de session Stripe invalide');
        }
        return $this->appel('GET', '/v1/checkout/sessions/' . $id);
    }

    // Webhook: true if the raw body was signed by Stripe with our secret (header Stripe-Signature: t=...,v1=...)
    public function signatureValide(string $corps, string $entete): bool
    {
        if ($this->secretWebhook === '') {
            return false;
        }
        $date = '';
        $signatures = [];
        foreach (explode(',', $entete) as $partie) {
            [$cle, $valeur] = array_pad(explode('=', trim($partie), 2), 2, '');
            if ($cle === 't') {
                $date = $valeur;
            } elseif ($cle === 'v1') {
                $signatures[] = $valeur;
            }
        }
        if (!ctype_digit($date) || abs(time() - (int) $date) > self::TOLERANCE) {
            return false;
        }
        $attendue = hash_hmac('sha256', $date . '.' . $corps, $this->secretWebhook);
        foreach ($signatures as $signature) {
            if (hash_equals($attendue, $signature)) {
                return true;
            }
        }
        return false;
    }

    private function appel(string $methode, string $chemin, array $donnees = [], string $idempotence = ''): array
    {
        if (!$this->estConfigure()) {
            throw new RuntimeException('Stripe non configuré (stripe.php)');
        }
        $entetes = ['Stripe-Version: ' . self::VERSION];
        if ($idempotence !== '') {
            $entetes[] = 'Idempotency-Key: ' . $idempotence; // a repeated request never opens two payments
        }
        $curl = curl_init($this->api . $chemin);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => $this->cle . ':',
            CURLOPT_HTTPHEADER     => $entetes,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);
        if ($methode === 'POST') {
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($donnees));
        }
        $reponse = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $erreur = curl_error($curl);
        curl_close($curl);
        if ($reponse === false) {
            throw new RuntimeException('Stripe injoignable : ' . $erreur);
        }
        $json = json_decode((string) $reponse, true);
        if ($code !== 200 || !is_array($json)) {
            throw new RuntimeException('Stripe HTTP ' . $code . ' : ' . ($json['error']['message'] ?? 'réponse illisible'));
        }
        return $json;
    }
}
