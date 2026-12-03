<?php
// PAGE : boutique de matériel (entrée du module) — les annonces des AUTRES agriculteurs (JOIN catégorie + vendeur),
// recherche / filtres (catégorie, achat / réservation, disponible) / tri (prix…), boutons Acheter / Réserver.
// L'admin consulte la boutique mais ne commande pas (RM10).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Boutique de matériel - AgriTech';
$tab = 'boutique';

$controller = new MaterielController();
$categories = (new CategorieMaterielController())->listCategories();

$filters = matFilters();
[$sort, $dir] = matSort();
$annonces = $controller->listBoutique($me, $filters, $sort, $dir);
$nbDispo = count(array_filter($annonces, fn ($m) => $controller->estDisponible($m)));
$currentOrder = $sort !== '' ? $sort . '-' . $dir : '';
$hasFilters = $filters['q'] !== '' || $filters['id_categorie'] !== '' || $filters['mode'] !== '' || $filters['dispo'] !== '' || $currentOrder !== '';

[$message, $erreur] = matFlash(
    [],
    [
        'introuvable'  => 'Ce matériel est introuvable.',
        'admin'        => 'Les administrateurs consultent la boutique mais ne vendent et ne commandent pas : utilisez l\'espace administrateur.',
        'propre'       => 'Ce matériel vous appartient : retrouvez-le dans « Mes annonces ».',
        'indisponible' => "Ce matériel n'est plus disponible.",
    ]
);
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="materiel.js?v=<?= @filemtime(__DIR__ . '/materiel.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main">
      <div class="mat-head">
        <div>
          <p class="mat-eyebrow">Matériel agricole</p>
          <h1>Boutique de matériel</h1>
          <p>Achetez ou réservez le matériel proposé par les autres agriculteurs.</p>
        </div>
        <?php if ($isAdmin): ?>
          <div class="mat-head-actions"><a class="button outline" href="../admin/admin_materiel/materiels.php">Gérer le module</a></div>
        <?php endif; ?>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($isAdmin): ?>
        <p class="mat-banner info"><?= matIcon('user') ?><span>Vue administrateur : consultation uniquement. Les achats et réservations sont réservés aux agriculteurs.</span></p>
      <?php endif; ?>

      <form method="get" action="materiel.php" class="mat-filters mat-filters-shop" novalidate data-materiel-form="filtre" role="search">
        <label class="mat-filter-search">
          <span class="mat-sr">Rechercher</span>
          <span class="mat-input-icon"><?= matIcon('search') ?>
            <input type="search" name="q" maxlength="150" placeholder="Rechercher un matériel…" value="<?= e($filters['q']) ?>">
          </span>
        </label>
        <label>Catégorie
          <select name="id_categorie" data-searchable="Rechercher…">
            <option value="">Toutes</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id_categorie'] ?>" <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Je veux
          <select name="mode">
            <option value="">Acheter ou réserver</option>
            <option value="achat" <?= $filters['mode'] === 'achat' ? 'selected' : '' ?>>Acheter</option>
            <option value="reservation" <?= $filters['mode'] === 'reservation' ? 'selected' : '' ?>>Réserver</option>
          </select>
        </label>
        <label>Trier par
          <select name="ordre">
            <option value="">Disponibles d'abord</option>
            <?php foreach (matBoutiqueSortChoices() as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $currentOrder === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="mat-check">
          <input type="checkbox" name="dispo" value="1" <?= $filters['dispo'] === '1' ? 'checked' : '' ?>>
          <span>Disponible uniquement</span>
        </label>
        <div class="mat-filter-buttons">
          <button type="submit">Filtrer</button>
          <?php if ($hasFilters): ?><a class="reset" href="materiel.php">Réinitialiser</a><?php endif; ?>
        </div>
      </form>

      <p class="mat-count"><?= count($annonces) ?> annonce<?= count($annonces) > 1 ? 's' : '' ?> · <?= $nbDispo ?> disponible<?= $nbDispo > 1 ? 's' : '' ?></p>

      <?php if (count($annonces) === 0): ?>
        <div class="mat-empty-state">
          <span class="mat-empty-icon"><?= matIcon('store') ?></span>
          <p><?= $hasFilters ? 'Aucune annonce ne correspond à ces filtres.' : "Aucun autre agriculteur n'a encore mis de matériel en vente." ?></p>
          <?php if ($hasFilters): ?><a class="button outline" href="materiel.php">Réinitialiser les filtres</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="mat-shop-grid">
          <?php foreach ($annonces as $m): ?>
            <?php
            $dispo = $controller->estDisponible($m);
            $raison = (int) $m['quantite'] === 0 ? 'Rupture de stock' : ($dispo ? '' : 'Indisponible (' . mb_strtolower($m['etat']) . ')');
            ?>
            <article class="mat-product <?= $dispo ? '' : 'is-off' ?>">
              <div class="mat-product-top">
                <span class="mat-product-cat"><?= e($m['nom_categorie']) ?></span>
                <span class="mat-tag <?= matEtatClass($m['etat']) ?>"><?= e($m['etat']) ?></span>
              </div>
              <h2><?= e($m['nom']) ?></h2>
              <p class="mat-product-seller"><?= matIcon('user') ?>Proposé par <?= e($m['prenom_user'] . ' ' . mb_substr($m['nom_user'], 0, 1) . '.') ?></p>
              <p class="mat-product-price"><?= e(matPrix($m['prix'])) ?><small>/ unité</small></p>
              <div class="mat-product-meta">
                <?= matStockBadge($m) ?>
                <span class="mat-mode <?= e($m['mode_offre']) ?>"><?= e(matModeLabel($m['mode_offre'])) ?></span>
              </div>
              <div class="mat-product-actions">
                <?php if ($isAdmin): ?>
                  <span class="mat-muted">Consultation</span>
                <?php elseif (!$dispo): ?>
                  <span class="mat-unavailable"><?= e($raison) ?></span>
                <?php else: ?>
                  <?php if ($controller->peutAcheter($m)): ?>
                    <a class="button" href="commander.php?id=<?= (int) $m['id_materiel'] ?>&amp;type=achat"><?= matIcon('cart') ?>Acheter</a>
                  <?php endif; ?>
                  <?php if ($controller->peutReserver($m)): ?>
                    <a class="button outline" href="commander.php?id=<?= (int) $m['id_materiel'] ?>&amp;type=reservation"><?= matIcon('calendar') ?>Réserver</a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
