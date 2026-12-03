<?php
// PAGE : toutes les annonces de matériel (admin) — liste avec catégorie et propriétaire (JOIN), prix / stock / mode,
// recherche / filtres / tri, compteurs de la boutique. RM18 : l'admin ne crée pas de matériel (modération seulement).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Matériel agricole - AgriTech';
$tab = 'materiels';

$controller = new MaterielController();
$categories = (new CategorieMaterielController())->listCategories();

$filters = matFilters();
[$sort, $dir] = matSort();
$materiels = $controller->listMateriels(null, $filters, $sort, $dir);
$stats = $controller->getStats(null, $filters);
$ownersFilter = $controller->listOwners();
$commandes = (new CommandeMaterielController())->getStats();

[$message, $erreur] = matFlash(
    ['modifie' => 'Annonce modifiée.', 'supprime' => 'Annonce supprimée.'],
    [
        'introuvable'  => 'Matériel introuvable.',
        'csrf'         => 'Requête invalide. Rechargez la page et réessayez.',
        'reservations' => "Impossible de supprimer ce matériel : des réservations sont en cours. Annulez-les d'abord dans « Commandes ».",
    ]
);
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <?php require __DIR__ . '/includes/assets.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="mat-admin">
          <div class="mat-head">
            <div>
              <p class="mat-eyebrow">Module matériel</p>
              <h1>Boutique de matériel</h1>
              <p>Les annonces de tous les agriculteurs. Vous pouvez les modifier ou les supprimer ; seuls les agriculteurs publient du matériel.</p>
            </div>
          </div>
          <?php require __DIR__ . '/includes/tabs.php'; ?>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

          <div class="mat-stats mat-stats-4">
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('box') ?></span><div><span>Annonces (sélection)</span><strong><?= $stats['total'] ?></strong></div></div>
            <a class="mat-stat <?= $stats['rupture'] > 0 ? 'alert-panne' : '' ?>" href="?ordre=stock-asc"><span class="mat-stat-icon"><?= matIcon('alert') ?></span><div><span>Rupture / stock bas</span><strong><?= $stats['rupture'] ?> / <?= $stats['stock_bas'] ?></strong></div></a>
            <a class="mat-stat" href="commandes.php"><span class="mat-stat-icon"><?= matIcon('cart') ?></span><div><span>Ventes / réservations</span><strong><?= $commandes['achats'] ?> / <?= $commandes['reservations'] ?></strong></div></a>
            <a class="mat-stat" href="commandes.php"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Montant des commandes</span><strong><?= e(matPrix($commandes['montant'])) ?></strong></div></a>
          </div>

          <section class="mat-list" aria-label="Liste des annonces">
            <?php
            $action = 'materiels.php';
            require __DIR__ . '/../../materiel/includes/filters.php';
            $showOwner = true;
            $editUrl = 'materiel_edit.php';
            $deleteUrl = 'materiel_delete.php';
            $emptyText = 'Aucune annonce ne correspond.';
            $emptyAction = '<a class="button outline" href="materiels.php">Réinitialiser les filtres</a>';
            require __DIR__ . '/../../materiel/includes/table.php';
            ?>
          </section>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
