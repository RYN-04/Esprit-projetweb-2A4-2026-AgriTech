<?php
// PAGE : mes commandes (agriculteur) — deux vues : mes achats / réservations (annulation d'une réservation, RM16)
// et les commandes reçues sur mes annonces. Filtres type / statut. JOIN commande + matériel + catégorie + utilisateurs.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mes commandes - AgriTech';
$tab = 'commandes';

$cc = new CommandeMaterielController();
$vue = matParam($_GET, 'vue') === 'recues' ? 'recues' : 'mes';
$filters = ['type' => matParam($_GET, 'type'), 'statut' => matParam($_GET, 'statut')];
$commandes = $vue === 'recues' ? $cc->listVentes($me, $filters) : $cc->listAchats($me, $filters);
$statsVentes = $cc->getStats($me);

[$message, $erreur] = matFlash(
    [
        'achat'       => 'Achat payé avec votre solde. Le vendeur a été prévenu. Votre contrat PDF est disponible ci-dessous (bouton « Contrat »).',
        'reservation' => "Réservation envoyée : elle est en attente de l'accord du vendeur et vos points sont bloqués. Vous pouvez l'annuler jusqu'à sa date. Le contrat PDF sera disponible ici dès qu'il aura accepté.",
        'annulee'     => 'Réservation annulée : le stock a été rendu au vendeur et vos points bloqués vous ont été rendus.',
        'confirmee'   => "Réservation acceptée : l'acheteur a été prévenu.",
        'refusee'     => "Réservation refusée : le stock a été remis en vente, les points rendus à l'acheteur et il a été prévenu.",
        'terminee'    => 'Matériel marqué comme rendu : la réservation est terminée, le stock a été remis en vente et vous avez reçu les points (moins la commission).',
    ],
    [
        'introuvable' => 'Commande introuvable.',
        'impossible'  => "Cette action n'est plus possible pour cette réservation (déjà traitée, ou date pas encore arrivée / déjà passée).",
        'contrat'     => "Pas de contrat pour cette commande : la réservation n'est pas acceptée, ou elle a été refusée ou annulée.",
        'qr'          => "Le contrat n'est pas disponible pour le moment. Réessayez plus tard.",
        'csrf'        => 'Requête invalide. Rechargez la page et réessayez.',
    ]
);
$base = ['vue' => $vue === 'recues' ? 'recues' : ''];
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
          <h1>Mes commandes</h1>
          <p>Ce que vous avez acheté ou réservé, et les commandes reçues sur vos annonces.</p>
        </div>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

      <nav class="mat-segment" aria-label="Type de commandes">
        <a href="commandes.php" class="<?= $vue === 'mes' ? 'active' : '' ?>">Mes achats et réservations</a>
        <a href="commandes.php?vue=recues" class="<?= $vue === 'recues' ? 'active' : '' ?>">Commandes reçues</a>
      </nav>

      <?php if ($vue === 'recues'): ?>
        <div class="mat-stats">
          <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('cart') ?></span><div><span>Ventes</span><strong><?= $statsVentes['achats'] ?></strong></div></div>
          <a class="mat-stat <?= $statsVentes['a_traiter'] > 0 ? 'alert-panne' : '' ?>" href="?vue=recues&amp;type=reservation&amp;statut=en_cours"><span class="mat-stat-icon"><?= matIcon('calendar') ?></span><div><span>Réservations à accepter</span><strong><?= $statsVentes['a_traiter'] ?></strong></div></a>
          <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('tag') ?></span><div><span>Montant</span><strong><?= e(matPrix($statsVentes['montant'])) ?></strong></div></div>
        </div>
      <?php endif; ?>

      <form method="get" action="commandes.php" class="mat-filters mat-filters-compact" novalidate>
        <?php if ($vue === 'recues'): ?><input type="hidden" name="vue" value="recues"><?php endif; ?>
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
          <?php if ($filters['type'] !== '' || $filters['statut'] !== ''): ?><a class="reset" href="commandes.php<?= $vue === 'recues' ? '?vue=recues' : '' ?>">Réinitialiser</a><?php endif; ?>
        </div>
      </form>

      <p class="mat-count"><?= count($commandes) ?> commande<?= count($commandes) > 1 ? 's' : '' ?></p>
      <?php if (count($commandes) === 0): ?>
        <div class="mat-empty-state">
          <span class="mat-empty-icon"><?= matIcon('list') ?></span>
          <p><?= $vue === 'recues' ? "Personne n'a encore commandé votre matériel." : "Vous n'avez encore rien acheté ni réservé." ?></p>
          <a class="button outline" href="<?= $vue === 'recues' ? 'mes_materiels.php' : 'materiel.php' ?>"><?= $vue === 'recues' ? 'Voir mes annonces' : 'Aller à la boutique' ?></a>
        </div>
      <?php else: ?>
        <div class="mat-table-wrap">
          <table class="mat-table mat-responsive">
            <thead>
              <tr>
                <th scope="col">Matériel</th>
                <th scope="col"><?= $vue === 'recues' ? 'Acheteur' : 'Vendeur' ?></th>
                <th scope="col">Type</th>
                <th scope="col" class="num">Qté</th>
                <th scope="col" class="num">Montant</th>
                <th scope="col">Date</th>
                <th scope="col">Statut</th>
                <th scope="col"><span class="mat-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($commandes as $c): ?>
                <tr>
                  <td class="mat-cell-title" data-label="Matériel"><strong><?= e($c['nom_materiel']) ?></strong><small class="mat-block"><?= e($c['nom_categorie']) ?></small></td>
                  <td data-label="<?= $vue === 'recues' ? 'Acheteur' : 'Vendeur' ?>">
                    <?= $vue === 'recues' ? e($c['prenom_acheteur'] . ' ' . $c['nom_acheteur']) : e($c['prenom_proprietaire'] . ' ' . $c['nom_proprietaire']) ?>
                  </td>
                  <td data-label="Type"><span class="mat-mode <?= $c['type_commande'] === 'achat' ? 'vente' : 'reservation' ?>"><?= e(CommandeMaterielController::TYPES[$c['type_commande']]) ?></span></td>
                  <td class="num" data-label="Quantité"><?= (int) $c['quantite'] ?></td>
                  <td class="num" data-label="Montant"><strong><?= e(matPrix($c['montant'])) ?></strong><small class="mat-block"><?= e(matPrix($c['prix_unitaire'])) ?> / u.</small></td>
                  <td data-label="Date">
                    <span><?= e(date('d/m/Y', strtotime($c['date_commande']))) ?>
                      <?php if ($c['date_reservation'] !== null): ?><small class="mat-block">pour le <?= e(date('d/m/Y', strtotime($c['date_reservation']))) ?></small><?php endif; ?>
                    </span>
                  </td>
                  <td data-label="Statut"><span><span class="mat-statut <?= e($c['statut']) ?>"><?= e(CommandeMaterielController::STATUTS[$c['statut']]) ?></span><?php if (isset(CommandeMaterielController::PAIEMENTS[$c['paiement']])): ?><small class="mat-block mat-paiement <?= e($c['paiement']) ?>"><?= e(CommandeMaterielController::PAIEMENTS[$c['paiement']]) ?></small><?php endif; ?></span></td>
                  <?php if ($vue === 'recues'): ?>
                    <td class="mat-cell-actions">
                      <?php if ($cc->aContrat($c) || $cc->peutAccepter($c) || $cc->peutRefuser($c) || $cc->peutTerminer($c)): ?>
                        <div class="mat-actions with-labels">
                          <?php if ($cc->aContrat($c)): ?><a class="edit" title="Télécharger le contrat PDF" href="contrat.php?id=<?= (int) $c['id_commande'] ?>"><?= matIcon('pdf') ?><span>Contrat</span></a><?php endif; ?>
                          <?php if ($cc->peutAccepter($c)): ?>
                            <form method="post" action="reservation_action.php">
                              <?= csrfField() ?>
                              <input type="hidden" name="id" value="<?= (int) $c['id_commande'] ?>">
                              <input type="hidden" name="action" value="accepter">
                              <button type="submit" class="accept" title="Accepter la réservation"><?= matIcon('check') ?><span>Accepter</span></button>
                            </form>
                          <?php endif; ?>
                          <?php if ($cc->peutRefuser($c)): ?>
                            <form method="post" action="reservation_action.php" data-confirm="Refuser la réservation de <?= e($c['prenom_acheteur'] . ' ' . $c['nom_acheteur']) ?> (<?= (int) $c['quantite'] ?> × « <?= e($c['nom_materiel']) ?> ») ? Le stock sera remis en vente." data-confirm-label="Refuser">
                              <?= csrfField() ?>
                              <input type="hidden" name="id" value="<?= (int) $c['id_commande'] ?>">
                              <input type="hidden" name="action" value="refuser">
                              <button type="submit" class="delete" title="Refuser la réservation"><?= matIcon('x') ?><span>Refuser</span></button>
                            </form>
                          <?php endif; ?>
                          <?php if ($cc->peutTerminer($c)): ?>
                            <form method="post" action="reservation_action.php" data-confirm="Le matériel « <?= e($c['nom_materiel']) ?> » vous a été rendu ? Les <?= (int) $c['quantite'] ?> unité(s) seront remises en stock." data-confirm-label="Marquer comme rendu">
                              <?= csrfField() ?>
                              <input type="hidden" name="id" value="<?= (int) $c['id_commande'] ?>">
                              <input type="hidden" name="action" value="rendu">
                              <button type="submit" class="edit" title="Marquer comme rendu"><?= matIcon('back') ?><span>Rendu</span></button>
                            </form>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php if ($c['type_commande'] === 'reservation' && $c['statut'] === 'confirmee' && !$cc->peutTerminer($c)): ?>
                        <small class="mat-muted">Rendu possible à partir du <?= e(date('d/m/Y', strtotime($c['date_reservation']))) ?></small>
                      <?php endif; ?>
                    </td>
                  <?php else: ?>
                    <td class="mat-cell-actions">
                      <?php if ($cc->aContrat($c) || $cc->peutAnnuler($c)): ?>
                        <div class="mat-actions with-labels">
                          <?php if ($cc->aContrat($c)): ?><a class="edit" title="Télécharger le contrat PDF" href="contrat.php?id=<?= (int) $c['id_commande'] ?>"><?= matIcon('pdf') ?><span>Contrat</span></a><?php endif; ?>
                          <?php if ($cc->peutAnnuler($c)): ?>
                          <form method="post" action="annuler.php" data-confirm="Annuler votre réservation de <?= (int) $c['quantite'] ?> × « <?= e($c['nom_materiel']) ?> » ? Vos points bloqués vous seront rendus." data-confirm-label="Annuler la réservation">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id_commande'] ?>">
                            <button type="submit" class="delete" title="Annuler la réservation"><?= matIcon('x') ?><span>Annuler</span></button>
                          </form>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
