<?php
// Appels AJAX du formulaire de mission (utilisateur connecté, lecture seule) : météo et recommandation.

require_once __DIR__ . '/includes/init.php';

$texte = fn (string $n) => is_string($_GET[$n] ?? null) ? $_GET[$n] : '';
header('Content-Type: application/json; charset=utf-8');

$date = $texte('date');
$dateValide = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;

if ($texte('action') === 'meteo' && $dateValide && is_numeric($texte('lat')) && is_numeric($texte('lng'))
    && abs((float) $texte('lat')) <= 85 && abs((float) $texte('lng')) <= 180) {
    echo json_encode(['meteo' => Meteo::prevision((float) $texte('lat'), (float) $texte('lng'), $date, $texte('type'))]);
} elseif ($texte('action') === 'reco' && $dateValide && is_numeric($texte('surface'))) {
    echo json_encode(['drones' => (new DroneController())->recommander($texte('type'), (float) $texte('surface'), $date, (int) $texte('id'))]);
} else {
    http_response_code(400);
    echo json_encode(['erreur' => 'Paramètres invalides.']);
}
