<?php
// PAGE : export PDF ou Excel (admin) des listes du module Matériel, avec les mêmes filtres et le même tri
// que la page affichée : ?quoi=annonces|categories|commandes&format=pdf|xlsx&<filtres de la page>.
// Lecture seule (GET) : aucune donnée n'est modifiée.

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/XlsxExport.php';
require_once __DIR__ . '/includes/PdfExport.php';

$quoi = matParam($_GET, 'quoi');
$format = matParam($_GET, 'format');
$pages = ['annonces' => 'materiels.php', 'categories' => 'categories.php', 'commandes' => 'commandes.php'];
if (!isset($pages[$quoi]) || !in_array($format, ['pdf', 'xlsx'], true)) {
    header('Location: materiels.php');
    exit;
}

$categories = (new CategorieMaterielController())->listCategories();
$nomsCategories = array_column($categories, 'nom_categorie', 'id_categorie');
[$sort, $dir] = matSort();
$filtres = []; // description lisible des filtres actifs (pour l'en-tête du fichier)

if ($quoi === 'annonces') {
    $mc = new MaterielController();
    $filters = matFilters();
    $lignes = $mc->listMateriels(null, $filters, $sort, $dir);
    $owners = array_column(array_map(fn ($o) => ['id' => $o['id_user'], 'nom' => $o['prenom'] . ' ' . $o['nom']], $mc->listOwners()), 'nom', 'id');
    $etatsStock = ['ok' => 'disponible', 'bas' => 'stock bas', 'rupture' => 'rupture'];
    if ($filters['q'] !== '') { $filtres[] = 'recherche « ' . $filters['q'] . ' »'; }
    if (isset($nomsCategories[(int) $filters['id_categorie']])) { $filtres[] = 'catégorie ' . $nomsCategories[(int) $filters['id_categorie']]; }
    if (in_array($filters['etat'], MaterielController::ETATS, true)) { $filtres[] = 'état ' . $filters['etat']; }
    if (isset(MaterielController::MODES[$filters['mode_offre']])) { $filtres[] = 'mode ' . MaterielController::MODES[$filters['mode_offre']]; }
    if (isset($etatsStock[$filters['stock']])) { $filtres[] = 'stock ' . $etatsStock[$filters['stock']]; }
    if ($filters['archive'] === '1') { $filtres[] = 'annonces archivées'; }
    if ($mc->parseEntier($filters['stock_min'], 0, MaterielController::QUANTITE_MAX) !== null) { $filtres[] = 'stock ≥ ' . $filters['stock_min']; }
    if ($mc->parseEntier($filters['stock_max'], 0, MaterielController::QUANTITE_MAX) !== null) { $filtres[] = 'stock ≤ ' . $filters['stock_max']; }
    if (isset($owners[(int) $filters['id_user']])) { $filtres[] = 'propriétaire ' . $owners[(int) $filters['id_user']]; }

    $titre = 'Annonces de matériel';
    $colonnes = [
        ['label' => 'Matériel', 'type' => 'text', 'width' => 28],
        ['label' => 'Catégorie', 'type' => 'text', 'width' => 20],
        ['label' => 'État', 'type' => 'text', 'width' => 12],
        ['label' => 'Prix unitaire', 'type' => 'money', 'width' => 15],
        ['label' => 'Stock', 'type' => 'int', 'width' => 8],
        ['label' => 'Seuil', 'type' => 'int', 'width' => 7],
        ['label' => 'Mode', 'type' => 'text', 'width' => 18],
        ['label' => 'Propriétaire', 'type' => 'text', 'width' => 18],
        ['label' => 'Email', 'type' => 'text', 'width' => 24],
        ['label' => 'Acquis le', 'type' => 'text', 'width' => 11],
    ];
    $donnees = array_map(fn ($m) => [
        $m['nom'], $m['nom_categorie'], $m['etat'], (float) $m['prix'], (int) $m['quantite'], (int) $m['seuil_alerte'],
        matModeLabel($m['mode_offre']), $m['prenom_user'] . ' ' . $m['nom_user'], $m['email_user'],
        date('d/m/Y', strtotime($m['date_acquisition'])),
    ], $lignes);
    $totaux = ['Total : ' . count($lignes) . ' annonce(s)', '', '', '', array_sum(array_column($donnees, 4)), '', '', '', '', ''];
} elseif ($quoi === 'categories') {
    $q = matParam($_GET, 'q');
    $lignes = (new CategorieMaterielController())->listCategories(null, $sort, $dir, $q);
    if ($q !== '') { $filtres[] = 'recherche « ' . $q . ' »'; }

    $titre = 'Catégories de matériel';
    $colonnes = [
        ['label' => 'Catégorie', 'type' => 'text', 'width' => 26],
        ['label' => 'Description', 'type' => 'text', 'width' => 52],
        ['label' => 'Matériels', 'type' => 'int', 'width' => 11],
        ['label' => 'En panne', 'type' => 'int', 'width' => 11],
    ];
    $donnees = array_map(fn ($c) => [$c['nom_categorie'], (string) $c['description'], (int) $c['nb_materiels'], (int) $c['nb_en_panne']], $lignes);
    $totaux = ['Total : ' . count($lignes) . ' catégorie(s)', '', array_sum(array_column($donnees, 2)), array_sum(array_column($donnees, 3))];
} else {
    $filters = ['q' => matParam($_GET, 'q'), 'type' => matParam($_GET, 'type'), 'statut' => matParam($_GET, 'statut')];
    if ($sort === '') {
        $dir = 'desc'; // même ordre par défaut que la page : les plus récentes d'abord
    }
    $lignes = (new CommandeMaterielController())->listAll($filters, $sort, $dir);
    if ($filters['q'] !== '') { $filtres[] = 'recherche « ' . $filters['q'] . ' »'; }
    if (isset(CommandeMaterielController::TYPES[$filters['type']])) { $filtres[] = 'type ' . CommandeMaterielController::TYPES[$filters['type']]; }
    if (isset(CommandeMaterielController::STATUTS[$filters['statut']])) { $filtres[] = 'statut ' . CommandeMaterielController::STATUTS[$filters['statut']]; }

    $titre = 'Commandes de matériel';
    $colonnes = [
        ['label' => 'N°', 'type' => 'int', 'width' => 5],
        ['label' => 'Date', 'type' => 'text', 'width' => 18],
        ['label' => 'Matériel', 'type' => 'text', 'width' => 25],
        ['label' => 'Acheteur', 'type' => 'text', 'width' => 16],
        ['label' => 'Vendeur', 'type' => 'text', 'width' => 16],
        ['label' => 'Type', 'type' => 'text', 'width' => 12],
        ['label' => 'Qté', 'type' => 'int', 'width' => 6],
        ['label' => 'Prix unitaire', 'type' => 'money', 'width' => 15],
        ['label' => 'Montant', 'type' => 'money', 'width' => 16],
        ['label' => 'Pour le', 'type' => 'text', 'width' => 11],
        ['label' => 'Statut', 'type' => 'text', 'width' => 16],
    ];
    $donnees = array_map(fn ($c) => [
        (int) $c['id_commande'], date('d/m/Y H:i', strtotime($c['date_commande'])), $c['nom_materiel'],
        $c['prenom_acheteur'] . ' ' . $c['nom_acheteur'], $c['prenom_proprietaire'] . ' ' . $c['nom_proprietaire'],
        CommandeMaterielController::TYPES[$c['type_commande']], (int) $c['quantite'], (float) $c['prix_unitaire'], (float) $c['montant'],
        $c['date_reservation'] !== null ? date('d/m/Y', strtotime($c['date_reservation'])) : '',
        CommandeMaterielController::STATUTS[$c['statut']],
    ], $lignes);
    // le total ne compte pas les commandes annulées ou refusées (comme les compteurs de la page)
    $montant = array_sum(array_map(fn ($c) => in_array($c['statut'], ['annulee', 'refusee'], true) ? 0 : (float) $c['montant'], $lignes));
    $totaux = ['', 'Total', '', '', '', '', '', '', $montant, '', ''];
    $note = 'Total : montant des commandes affichées, sans les commandes annulées ou refusées.';
}

$meta = [
    'Exporté le ' . date('d/m/Y à H:i') . ' par ' . $_SESSION['prenom'] . ' ' . $_SESSION['nom'] . ' (administrateur)',
    'Filtres : ' . (count($filtres) > 0 ? implode(', ', $filtres) : 'aucun (toutes les lignes)'),
    count($donnees) . ' ligne(s)' . ($sort !== '' ? ' — tri : ' . $sort . ' (' . ($dir === 'desc' ? 'décroissant' : 'croissant') . ')' : ''),
];
if (isset($note)) {
    $meta[] = $note;
}
$fichier = 'agritech-' . $quoi . '-' . date('Ymd-Hi') . '.' . $format;

if ($format === 'xlsx') {
    XlsxExport::send($fichier, $titre, $meta, $colonnes, $donnees, $totaux);
} else {
    PdfExport::send($fichier, $titre, $meta, $colonnes, $donnees, $totaux);
}
exit;
