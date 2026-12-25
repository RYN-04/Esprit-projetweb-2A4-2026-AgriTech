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
        'mode'         => matParam($_GET, 'mode'),  // boutique : achat | reservation
        'dispo'        => matParam($_GET, 'dispo'), // boutique : '1' = seulement le matériel disponible
        'mode_offre'   => matParam($_GET, 'mode_offre'), // mode exact : vente | reservation | vente_reservation
        'stock'        => matParam($_GET, 'stock'),      // état du stock : rupture | bas | ok
        'stock_min'    => matParam($_GET, 'stock_min'),  // nombre d'unités minimum
        'stock_max'    => matParam($_GET, 'stock_max'),  // nombre d'unités maximum
        'archive'      => matParam($_GET, 'archive'),    // '1' = annonces archivées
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
        'prix-asc'              => 'Prix croissant',
        'prix-desc'             => 'Prix décroissant',
        'stock-asc'             => 'Stock (le plus bas)',
    ];
    if ($withOwner) {
        $choices['proprietaire-asc'] = 'Propriétaire';
    }
    return $choices;
}

// Choix « Trier par » de la boutique
function matBoutiqueSortChoices(): array
{
    return [
        'prix-asc'              => 'Prix croissant',
        'prix-desc'             => 'Prix décroissant',
        'nom-asc'               => 'Nom (A → Z)',
        'stock-desc'            => 'Plus de stock',
        'etat-asc'              => 'Meilleur état',
        'date_acquisition-desc' => 'Plus récent',
    ];
}

// Valeurs du formulaire d'annonce : depuis une ligne de la base (modification) ou valeurs par défaut (ajout)
function matListingValues(?array $row = null): array
{
    if ($row === null) {
        return ['nom' => '', 'id_categorie' => '', 'etat' => '', 'date_acquisition' => '',
                'prix' => '', 'quantite' => '1', 'mode_offre' => 'vente', 'seuil_alerte' => '2'];
    }
    return [
        'nom'              => $row['nom'],
        'id_categorie'     => (string) $row['id_categorie'],
        'etat'             => $row['etat'],
        'date_acquisition' => $row['date_acquisition'],
        'prix'             => str_replace('.', ',', (string) $row['prix']),
        'quantite'         => (string) $row['quantite'],
        'mode_offre'       => $row['mode_offre'],
        'seuil_alerte'     => (string) $row['seuil_alerte'],
    ];
}

// Valeurs envoyées par le formulaire (mêmes clés que matListingValues)
function matListingPost(): array
{
    $values = [];
    foreach (array_keys(matListingValues()) as $name) {
        $values[$name] = matParam($_POST, $name);
    }
    return $values;
}

// Prix affiché : 1 200,50 TND
function matPrix($value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' TND';
}

// Points du solde : 1 200,50 points (1 point = 1 TND)
function matPoints($value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' points';
}

// Libellé du mode de vente
function matModeLabel(string $mode): string
{
    return MaterielController::MODES[$mode] ?? $mode;
}

// Étiquette de stock : rupture (0), stock bas (≤ seuil) ou quantité disponible
function matStockBadge(array $m): string
{
    $q = (int) $m['quantite'];
    if ($q === 0) {
        return '<span class="mat-stock rupture">Rupture</span>';
    }
    $cls = $q <= (int) $m['seuil_alerte'] ? 'bas' : 'ok';
    $txt = $q . ' en stock' . ($cls === 'bas' ? ' · bas' : '');
    return '<span class="mat-stock ' . $cls . '">' . e($txt) . '</span>';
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
        'cart'   => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.5L21 8H6"/>',
        'bell'   => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'store'  => '<path d="M3 9 4.5 4h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/>',
        'list'   => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'check'  => '<path d="M20 6 9 17l-5-5"/>',
        'x'      => '<path d="M18 6 6 18M6 6l12 12"/>',
        'pdf'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M9 13h6M9 17h4"/>',
        'qr'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v.01M14 21h.01M18 21h3v-3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2Z"/><circle cx="12" cy="13" r="4"/>',
        'archive' => '<rect x="2" y="4" width="20" height="5" rx="1"/><path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9M10 13h4"/>',
        'restore' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
        'wallet' => '<path d="M20 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"/><path d="M17 14h.01"/>',
        'card'   => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'sheet'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/>',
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
