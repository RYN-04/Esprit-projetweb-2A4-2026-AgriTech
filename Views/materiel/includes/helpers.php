<?php
declare(strict_types=1);

// Petits helpers d'affichage du module Matériel (pages agriculteur et admin).

if (!function_exists('e')) {
    // Affiche une valeur en sécurité (anti XSS)
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Valeur texte d'un paramètre ($_GET / $_POST) : '' si absent ou si ce n'est pas une chaîne (ex: tableau forgé)
function matParam(array $source, string $key): string
{
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

// Message d'erreur placé sous un champ (rien si pas d'erreur)
function matError(array $errors, string $name): string
{
    return isset($errors[$name]) ? '<span class="field-error">' . e($errors[$name]) . '</span>' : '';
}

// Classe CSS "invalid" si le champ a une erreur
function matInvalid(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'invalid' : '';
}

// Filtres de la liste lus dans l'URL (les valeurs invalides sont ignorées par le Controller)
function matFilters(): array
{
    return [
        'q'            => matParam($_GET, 'q'),
        'id_categorie' => matParam($_GET, 'id_categorie'),
        'etat'         => matParam($_GET, 'etat'),
        'id_user'      => matParam($_GET, 'id_user'),
    ];
}

// Lien d'en-tête de colonne triable : garde les filtres, inverse le sens si la colonne est déjà triée
function matSortLink(string $label, string $key, string $sort, string $dir, array $filters): string
{
    $newDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    $params = array_filter($filters, fn ($v) => $v !== '') + ['tri' => $key, 'sens' => $newDir];
    $arrow = $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="?' . e(http_build_query($params)) . '">' . e($label) . $arrow . '</a>';
}

// Classe CSS de l'étiquette d'état (couleur)
function matEtatClass(string $etat): string
{
    $map = ['Neuf' => 'neuf', 'Bon état' => 'bon', 'Usé' => 'use', 'En panne' => 'panne', 'En réparation' => 'reparation'];
    return $map[$etat] ?? '';
}

// Messages ?ok=... / ?erreur=... après une redirection
function matFlash(array $okMessages, array $errorMessages): array
{
    $ok = matParam($_GET, 'ok');
    $err = matParam($_GET, 'erreur');
    return [$okMessages[$ok] ?? '', $errorMessages[$err] ?? ''];
}
