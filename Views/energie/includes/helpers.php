<?php
declare(strict_types=1);

// Petits helpers d'affichage partagés par les pages du module Énergie (agriculteur et admin).

// Heure de la Tunisie : sans cela PHP utilise le fuseau de php.ini (souvent UTC) et, la nuit,
// « aujourd'hui » est faux : une date du jour était refusée comme « dans le futur ».
date_default_timezone_set('Africa/Tunis');

if (!function_exists('e')) {
    // Affiche une valeur en sécurité (anti XSS)
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Valeur texte d'un paramètre ($_GET / $_POST) : '' si absent ou si ce n'est pas une chaîne (ex: tableau forgé)
function paramString(array $source, string $key): string
{
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

// Message d'erreur placé sous un champ (rien si pas d'erreur)
function fieldError(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<span class="field-error">' . e($errors[$name]) . '</span>' : '';
}

// Classe CSS "invalid" si le champ a une erreur
function invalidClass(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'invalid' : '';
}

// Arrête la page avec un message clair si la base n'a pas été mise à jour (au lieu d'une erreur générique)
function requireEnergieSchema(EnergieController $controller): void
{
    if ($controller->schemaIsUpToDate()) {
        return;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Base de données à mettre à jour</title></head>'
       . '<body style="font-family:system-ui,Arial,sans-serif;max-width:560px;margin:60px auto;padding:0 20px">'
       . '<h1>Base de données à mettre à jour</h1>'
       . '<p>Le module Énergie a besoin de nouvelles colonnes. Dans phpMyAdmin (base <b>agritech</b>), importez '
       . '<code>migration_energie.sql</code> (ou <code>schema.sql</code> puis <code>seed.sql</code> pour repartir de zéro), puis rechargez la page.</p>'
       . '</body></html>';
    exit;
}

// Nom complet de l'utilisateur connecté (pour les messages de notification)
function currentUserName(): string
{
    return trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
}
