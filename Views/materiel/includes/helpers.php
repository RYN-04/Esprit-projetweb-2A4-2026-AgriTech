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

// Tri demandé : [colonne, sens]. Accepte ?tri=…&sens=… (en-têtes du tableau) ou ?ordre=colonne-sens
// (liste « Trier par », utile sur mobile où les en-têtes sont cachés). Le Controller ignore une colonne inconnue.
function matSort(): array
{
    $ordre = matParam($_GET, 'ordre');
    if ($ordre !== '' && preg_match('/^([a-z_]+)-(asc|desc)$/', $ordre, $m)) {
        return [$m[1], $m[2]];
    }
    return [matParam($_GET, 'tri'), matParam($_GET, 'sens') === 'desc' ? 'desc' : 'asc'];
}

// Choix de la liste « Trier par » : valeur 'colonne-sens' => libellé
function matSortChoices(bool $withOwner = false): array
{
    $choices = [
        'nom-asc'               => 'Nom (A → Z)',
        'nom-desc'              => 'Nom (Z → A)',
        'date_acquisition-desc' => 'Plus récent',
        'date_acquisition-asc'  => 'Plus ancien',
        'categorie-asc'         => 'Catégorie',
        'etat-asc'              => 'État (neuf → en panne)',
        'etat-desc'             => "État (en panne d'abord)",
    ];
    if ($withOwner) {
        $choices['proprietaire-asc'] = 'Propriétaire';
    }
    return $choices;
}

// Petites icônes SVG (traits, couleur = currentColor) utilisées dans les pages du module
function matIcon(string $name): string
{
    $paths = [
        'box'    => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'alert'  => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'tool'   => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z"/>',
        'tag'    => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/>',
        'trash'  => '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 10v6M14 10v6"/>',
        'back'   => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    ];
    return '<svg class="mat-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($paths[$name] ?? '') . '</svg>';
}

// Choix « Trier par » de la liste des catégories (admin)
function matCategorySortChoices(): array
{
    return [
        'nom-asc'        => 'Nom (A → Z)',
        'nom-desc'       => 'Nom (Z → A)',
        'materiels-desc' => 'Plus de matériels',
        'materiels-asc'  => 'Moins de matériels',
        'panne-desc'     => 'Plus de pannes',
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
