<?php
// PAGE : mes annonces (agriculteur ou admin : chacun voit seulement les siennes) — mon matériel mis en vente / location : stock, prix, mode,
// compteurs (rupture, stock bas), recherche / filtres / tri, ajout. Chaque agriculteur ne voit que le sien.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mes annonces - AgriTech';
$tab = 'annonces';

$controller = new MaterielController();
$categories = (new CategorieMaterielController())->listCategories($me); // nb_materiels = mon matériel seulement

$values = matListingValues();
$errors = [];
$errorCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = matListingPost();
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->validate($me, $values);
        if (count($errors) === 0) {
            $added = $controller->addMateriel($controller->fromForm(null, $me, $values));
            header('Location: mes_materiels.php?' . ($added ? 'ok=ajoute' : 'erreur=compte'));
            exit;
        }
    }
}

$filters = matFilters();
$filters['id_user'] = ''; // filtre propriétaire réservé à l'admin
[$sort, $dir] = matSort();
$materiels = $controller->listMateriels($me, $filters, $sort, $dir);
$stats = $controller->getStats($me);
$ventes = (new CommandeMaterielController())->getStats($me);
// Pastilles : seulement les catégories où j'ai du matériel (la liste complète reste dans le filtre)
$usedCategories = array_values(array_filter($categories, fn ($c) => (int) $c['nb_materiels'] > 0));

[$message, $erreur] = matFlash(
    ['ajoute' => 'Annonce ajoutée : elle est visible dans la boutique.', 'modifie' => 'Annonce modifiée.', 'supprime' => 'Annonce supprimée.', 'archive' => 'Annonce archivée : elle n\'est plus dans la boutique et ses contrats restent valides. Retrouvez-la avec « Afficher : Archivées ».', 'restaure' => 'Annonce restaurée : elle est de nouveau active.'],
    [
        'introuvable'  => 'Matériel introuvable.',
        'csrf'         => 'Requête invalide. Rechargez la page et réessayez.',
        'reservations' => 'Impossible de supprimer ce matériel : des réservations sont en cours. Elles doivent être terminées ou annulées avant.',
        'archive'      => "Cette annonce est archivée : restaurez-la avant de la modifier.",
        'doublon'      => "Impossible de restaurer cette annonce : une annonce active a déjà le même nom dans la même catégorie.",
        'contrats'     => "Impossible de supprimer ce matériel : des contrats y sont liés et doivent rester vérifiables. Pour ne plus le proposer, archivez-le.",
        'compte'       => "Votre compte doit être actif pour mettre du matériel en vente.",
    ]
);
$formOpen = count($errors) > 0 || $errorCsrf !== '' || $stats['total'] === 0; // ouvert s'il y a quelque chose à corriger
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
          <p class="mat-eyebrow">Boutique de matériel</p>
          <h1>Mes annonces</h1>
          <p>Le matériel que vous proposez aux autres agriculteurs : prix, stock et mode (vente, réservation ou les deux).</p>
        </div>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>

      <div class="mat-stats mat-stats-4">
        <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('box') ?></span><div><span>Annonces</span><strong><?= $stats['total'] ?></strong></div></div>
        <a class="mat-stat <?= $stats['rupture'] > 0 ? 'alert-panne' : '' ?>" href="?ordre=stock-asc"><span class="mat-stat-icon"><?= matIcon('alert') ?></span><div><span>Rupture / stock bas</span><strong><?= $stats['rupture'] ?> / <?= $stats['stock_bas'] ?></strong></div></a>
        <a class="mat-stat" href="commandes.php?vue=recues"><span class="mat-stat-icon"><?= matIcon('cart') ?></span><div><span>Ventes / réservations</span><strong><?= $ventes['achats'] ?> / <?= $ventes['reservations'] ?></strong></div></a>
        <a class="mat-stat" href="commandes.php?vue=recues"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Montant des commandes</span><strong><?= e(matPrix($ventes['montant'])) ?></strong></div></a>
      </div>
      <?php if ($stats['rupture'] > 0 || $stats['en_panne'] > 0): ?>
        <p class="mat-banner"><?= matIcon('alert') ?>
          <span>
            <?php if ($stats['rupture'] > 0): ?><?= $stats['rupture'] ?> annonce<?= $stats['rupture'] > 1 ? 's' : '' ?> en rupture de stock<?php endif; ?>
            <?= $stats['rupture'] > 0 && $stats['en_panne'] > 0 ? ' · ' : '' ?>
            <?php if ($stats['en_panne'] > 0): ?><?= $stats['en_panne'] ?> matériel<?= $stats['en_panne'] > 1 ? 's' : '' ?> en panne (non commandable)<?php endif; ?>
          </span>
          <a href="?ordre=stock-asc">Voir</a>
        </p>
      <?php endif; ?>

      <?php if (count($usedCategories) > 0): ?>
        <nav class="mat-cats" aria-label="Mes annonces par catégorie">
          <a class="mat-cat <?= $filters['id_categorie'] === '' ? 'active' : '' ?>" href="mes_materiels.php">Tout <b><?= $stats['total'] ?></b></a>
          <?php foreach ($usedCategories as $c): ?>
            <a class="mat-cat <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'active' : '' ?>" href="?id_categorie=<?= (int) $c['id_categorie'] ?>" title="<?= e((string) $c['description']) ?>">
              <?= e($c['nom_categorie']) ?> <b><?= (int) $c['nb_materiels'] ?></b>
            </a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <div class="mat-layout">
        <details class="mat-card mat-add" id="ajouter" <?= $formOpen ? 'open data-keep-open' : 'open' ?>>
          <summary><span class="mat-add-icon"><?= matIcon('plus') ?></span>Mettre du matériel en vente</summary>
          <?php if (count($categories) === 0): ?>
            <p class="mat-muted">Aucune catégorie n'est disponible pour le moment. L'administrateur doit d'abord en créer.</p>
          <?php else: ?>
            <form method="post" action="mes_materiels.php" novalidate data-materiel-form="materiel">
              <?= csrfField() ?>
              <?php require __DIR__ . '/includes/form.php'; ?>
              <div class="mat-buttons"><button type="submit"><?= matIcon('plus') ?>Publier l'annonce</button></div>
            </form>
          <?php endif; ?>
        </details>

        <section class="mat-list" aria-label="Liste de mes annonces">
          <?php
          $action = 'mes_materiels.php';
          require __DIR__ . '/includes/filters.php';
          $editUrl = 'edit.php'; $qrUrl = 'qr.php';
          $deleteUrl = 'delete.php'; $archiveUrl = 'archiver.php';
          $emptyText = $filters['archive'] === '1' ? "Vous n'avez aucune annonce archivée avec ces filtres." : ($stats['total'] === 0 ? "Vous n'avez encore mis aucun matériel en vente." : 'Aucune annonce ne correspond à ces filtres.');
          $emptyAction = $stats['total'] === 0 && $filters['archive'] !== '1' ? '<a class="button" href="#ajouter" data-open-add>Publier ma première annonce</a>' : '<a class="button outline" href="mes_materiels.php">Réinitialiser les filtres</a>';
          require __DIR__ . '/includes/table.php';
          ?>
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
