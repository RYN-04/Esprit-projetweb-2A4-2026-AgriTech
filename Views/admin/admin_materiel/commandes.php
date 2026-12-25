<?php
// PAGE : toutes les commandes de la boutique (admin) — achats et réservations (JOIN commande + matériel + catégorie +
// acheteur + vendeur), recherche / filtres / tri, compteurs, annulation d'une réservation en cours (RM16).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Commandes de matériel - AgriTech';
$tab = 'commandes';

$cc = new CommandeMaterielController();
$filters = ['q' => matParam($_GET, 'q'), 'type' => matParam($_GET, 'type'), 'statut' => matParam($_GET, 'statut')];
[$sort, $dir] = matSort();
if ($sort === '') {
    $dir = 'desc'; // par défaut : les plus récentes d'abord
}
$commandes = $cc->listAll($filters, $sort, $dir);
$stats = $cc->getStats();
$hasFilters = $filters['q'] !== '' || $filters['type'] !== '' || $filters['statut'] !== '';

[$message, $erreur] = matFlash(
    ['annulee' => "Réservation annulée : le stock a été rendu, les points remboursés, et l'acheteur comme le vendeur ont été prévenus."],
    [
        'introuvable' => 'Commande introuvable.',
        'impossible'  => 'Seule une réservation en attente ou confirmée peut être annulée.',
        'csrf'        => 'Requête invalide. Rechargez la page et réessayez.',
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
              <h1>Commandes</h1>
              <p>Achats et réservations passés entre agriculteurs. Une réservation en cours peut être annulée : le stock est rendu au vendeur.</p>
            </div>
          </div>
          <div class="mat-toolbar">
            <?php require __DIR__ . '/includes/tabs.php'; ?>
            <?php $exportQuoi = 'commandes'; require __DIR__ . '/includes/export_buttons.php'; ?>
          </div>

          <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
          <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

          <div class="mat-stats mat-stats-4">
            <a class="mat-stat" href="?type=achat"><span class="mat-stat-icon"><?= matIcon('cart') ?></span><div><span>Achats</span><strong><?= $stats['achats'] ?></strong></div></a>
            <a class="mat-stat" href="?type=reservation&amp;statut=en_cours"><span class="mat-stat-icon"><?= matIcon('calendar') ?></span><div><span>Réservations actives (dont en attente)</span><strong><?= $stats['reservations'] ?> (<?= $stats['a_traiter'] ?>)</strong></div></a>
            <a class="mat-stat" href="?statut=annulee"><span class="mat-stat-icon"><?= matIcon('x') ?></span><div><span>Annulées / refusées</span><strong><?= $stats['annulees'] ?></strong></div></a>
            <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Montant (hors annulées)</span><strong><?= e(matPrix($stats['montant'])) ?></strong></div></div>
          </div>

          <form method="get" action="commandes.php" class="mat-filters" novalidate data-materiel-form="filtre" role="search">
            <label class="mat-filter-search">
              <span class="mat-sr">Rechercher</span>
              <span class="mat-input-icon"><?= matIcon('search') ?>
                <input type="search" name="q" maxlength="150" placeholder="Matériel, acheteur ou vendeur…" value="<?= e($filters['q']) ?>">
              </span>
            </label>
            <label>Type
              <select name="type">
                <option value="">Tous</option>
                <?php foreach (CommandeMaterielController::TYPES as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $filters['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Statut
              <select name="statut">
                <option value="">Tous</option>
                <?php foreach (CommandeMaterielController::STATUTS as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $filters['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="mat-filter-buttons">
              <button type="submit">Filtrer</button>
              <?php if ($hasFilters || matParam($_GET, 'tri') !== ''): ?><a class="reset" href="commandes.php">Réinitialiser</a><?php endif; ?>
            </div>
          </form>

          <p class="mat-count"><?= count($commandes) ?> commande<?= count($commandes) > 1 ? 's' : '' ?></p>
          <?php if (count($commandes) === 0): ?>
            <div class="mat-empty-state">
              <span class="mat-empty-icon"><?= matIcon('cart') ?></span>
              <p><?= $hasFilters ? 'Aucune commande ne correspond à ces filtres.' : 'Aucune commande pour le moment.' ?></p>
            </div>
          <?php else: ?>
            <div class="mat-table-wrap">
              <table class="mat-table mat-responsive">
                <thead>
                  <tr>
                    <th scope="col"><?= matSortLink('Date', 'date', $sort, $dir, $filters) ?></th>
                    <th scope="col"><?= matSortLink('Matériel', 'materiel', $sort, $dir, $filters) ?></th>
                    <th scope="col"><?= matSortLink('Acheteur', 'acheteur', $sort, $dir, $filters) ?></th>
                    <th scope="col">Vendeur</th>
                    <th scope="col">Type</th>
                    <th scope="col" class="num"><?= matSortLink('Montant', 'montant', $sort, $dir, $filters) ?></th>
                    <th scope="col"><?= matSortLink('Statut', 'statut', $sort, $dir, $filters) ?></th>
                    <th scope="col"><span class="mat-sr">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($commandes as $c): ?>
                    <tr>
                      <td data-label="Date">
                        <span><?= e(date('d/m/Y H:i', strtotime($c['date_commande']))) ?>
                          <?php if ($c['date_reservation'] !== null): ?><small class="mat-block">pour le <?= e(date('d/m/Y', strtotime($c['date_reservation']))) ?></small><?php endif; ?>
                        </span>
                      </td>
                      <td class="mat-cell-title" data-label="Matériel"><strong><?= e($c['nom_materiel']) ?></strong><small class="mat-block"><?= e($c['nom_categorie']) ?></small></td>
                      <td data-label="Acheteur"><span><?= e($c['prenom_acheteur'] . ' ' . $c['nom_acheteur']) ?><small class="mat-block"><?= e($c['email_acheteur']) ?></small></span></td>
                      <td data-label="Vendeur"><?= e($c['prenom_proprietaire'] . ' ' . $c['nom_proprietaire']) ?></td>
                      <td data-label="Type"><span class="mat-mode <?= $c['type_commande'] === 'achat' ? 'vente' : 'reservation' ?>"><?= e(CommandeMaterielController::TYPES[$c['type_commande']]) ?></span></td>
                      <td class="num" data-label="Montant"><strong><?= e(matPrix($c['montant'])) ?></strong><small class="mat-block"><?= (int) $c['quantite'] ?> × <?= e(matPrix($c['prix_unitaire'])) ?></small></td>
                      <td data-label="Statut"><span><span class="mat-statut <?= e($c['statut']) ?>"><?= e(CommandeMaterielController::STATUTS[$c['statut']]) ?></span><?php if (isset(CommandeMaterielController::PAIEMENTS[$c['paiement']])): ?><small class="mat-block mat-paiement <?= e($c['paiement']) ?>"><?= e(CommandeMaterielController::PAIEMENTS[$c['paiement']]) ?></small><?php endif; ?></span></td>
                      <td class="mat-cell-actions">
                        <?php $annulable = $c['type_commande'] === 'reservation' && in_array($c['statut'], CommandeMaterielController::STATUTS_ACTIFS, true); ?>
                        <?php if ($annulable || $cc->aContrat($c)): ?>
                          <div class="mat-actions">
                            <?php if ($cc->aContrat($c)): ?><a class="edit" title="Télécharger le contrat PDF" href="../../materiel/contrat.php?id=<?= (int) $c['id_commande'] ?>"><?= matIcon('pdf') ?><span>Contrat</span></a><?php endif; ?>
                            <?php if ($annulable): ?>
                            <form method="post" action="commande_annuler.php" data-confirm="Annuler la réservation de <?= e($c['prenom_acheteur'] . ' ' . $c['nom_acheteur']) ?> (<?= (int) $c['quantite'] ?> × « <?= e($c['nom_materiel']) ?> ») ? Le stock sera rendu au vendeur et les points à l'acheteur." data-confirm-label="Annuler la réservation">
                              <?= csrfField() ?>
                              <input type="hidden" name="id" value="<?= (int) $c['id_commande'] ?>">
                              <button type="submit" class="delete" title="Annuler la réservation"><?= matIcon('x') ?><span>Annuler</span></button>
                            </form>
                            <?php endif; ?>
                          </div>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
