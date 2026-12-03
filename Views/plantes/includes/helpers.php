<?php
declare(strict_types=1);

// Petits helpers d'affichage du module Plantes (pages agriculteur et admin).

if (!function_exists('e')) {
    // Affiche une valeur en sécurité (anti XSS)
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Valeur texte d'un paramètre ($_GET / $_POST) : '' si absent ou si ce n'est pas une chaîne (ex: tableau forgé)
function plParam(array $source, string $key): string
{
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

// Message d'erreur placé sous un champ (rien si pas d'erreur)
function plError(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<span class="field-error">' . e($errors[$name]) . '</span>' : '';
}

// Classe CSS "invalid" si le champ a une erreur
function plInvalid(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'invalid' : '';
}

// Messages ?ok=... / ?erreur=... après une redirection
function plFlash(array $okMessages, array $errorMessages): array
{
    $ok = plParam($_GET, 'ok');
    $err = plParam($_GET, 'erreur');
    return [$okMessages[$ok] ?? '', $errorMessages[$err] ?? ''];
}

// 12/03/2026 à partir de 2026-03-12 ('—' si vide)
function plDate(?string $date): string
{
    return ($date === null || $date === '') ? '—' : date('d/m/Y', strtotime($date));
}

// Début d'un texte pour les tableaux
function plExcerpt(string $text, int $max = 90): string
{
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
}

// Étiquette lisible d'un type / d'un statut (valeur inconnue : affichée telle quelle)
function plTypeLabel(string $type): string
{
    return PlanteController::TYPES[$type] ?? $type;
}

function plStatutLabel(string $statut): string
{
    return PlanteController::STATUTS[$statut] ?? $statut;
}

// Choix « Trier par » : valeur 'colonne-sens' => libellé
function plSortChoices(bool $withOwner = false): array
{
    $choices = [
        'nom-asc'        => 'Nom (A → Z)',
        'nom-desc'       => 'Nom (Z → A)',
        'type-asc'       => 'Type',
        'traitements-desc' => 'Plus de traitements',
        'dernier-asc'    => 'Traité il y a le plus longtemps',
        'dernier-desc'   => 'Traité le plus récemment',
    ];
    if ($withOwner) {
        $choices['proprietaire-asc'] = 'Agriculteur';
    }
    return $choices;
}

function plTraitementSortChoices(bool $withOwner = false): array
{
    $choices = [
        'date-desc'   => 'Plus récents',
        'date-asc'    => 'Plus anciens',
        'plante-asc'  => 'Plante (A → Z)',
        'statut-asc'  => 'Statut',
    ];
    if ($withOwner) {
        $choices['proprietaire-asc'] = 'Agriculteur';
    }
    return $choices;
}

// Tri demandé via ?ordre=colonne-sens : [colonne, sens]. Le Controller ignore une colonne inconnue.
function plSort(string $default): array
{
    $ordre = plParam($_GET, 'ordre');
    if ($ordre === '' || !preg_match('/^([a-z_]+)-(asc|desc)$/', $ordre, $m)) {
        $ordre = $default;
        preg_match('/^([a-z_]+)-(asc|desc)$/', $ordre, $m);
    }
    return [$m[1], $m[2], $ordre];
}

// Petites icônes SVG (traits, couleur = currentColor)
function plIcon(string $name): string
{
    $paths = [
        'leaf'     => '<path d="M12 22V10M12 10C12 6 9 3 4 3c0 5 3 7 8 7ZM12 14c0-4 3-7 8-7 0 5-3 7-8 7Z"/>',
        'drop'     => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"/>',
        'alert'    => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'back'     => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
    ];
    return '<svg class="pl-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($paths[$name] ?? '') . '</svg>';
}
