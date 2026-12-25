<?php
// Liste des annonces (tableau sur grand écran, cartes sur mobile via data-label). Agriculteur et admin.
// La date d'acquisition reste visible dans le formulaire de modification et triable via « Trier par ».
// Variables attendues : $materiels, $sort, $dir, $filters, $editUrl, $deleteUrl, $archiveUrl, $qrUrl (page du QR code), $emptyText ;
// optionnel : $showOwner (admin : colonne propriétaire), $emptyAction (HTML d'un bouton dans l'état vide)
$showOwner = $showOwner ?? false;
$emptyAction = $emptyAction ?? '';
$nb = count($materiels);
?>
<p class="mat-count"><?= $nb ?> matériel<?= $nb > 1 ? 's' : '' ?></p>
<?php if ($nb === 0): ?>
  <div class="mat-empty-state">
    <span class="mat-empty-icon"><?= matIcon('box') ?></span>
    <p><?= e($emptyText) ?></p>
    <?= $emptyAction ?>
  </div>
<?php else: ?>
  <div class="mat-table-wrap">
    <table class="mat-table mat-responsive">
      <thead>
        <tr>
          <th scope="col"><?= matSortLink('Matériel', 'nom', $sort, $dir, $filters) ?></th>
          <th scope="col"><?= matSortLink('Catégorie', 'categorie', $sort, $dir, $filters) ?></th>
          <th scope="col"><?= matSortLink('État', 'etat', $sort, $dir, $filters) ?></th>
          <th scope="col" class="num"><?= matSortLink('Prix', 'prix', $sort, $dir, $filters) ?></th>
          <th scope="col"><?= matSortLink('Stock', 'stock', $sort, $dir, $filters) ?></th>
          <th scope="col">Mode</th>
          <?php if ($showOwner): ?><th scope="col"><?= matSortLink('Propriétaire', 'proprietaire', $sort, $dir, $filters) ?></th><?php endif; ?>
          <th scope="col"><span class="mat-sr">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($materiels as $m): ?>
          <tr class="<?= $m['etat'] === 'En panne' || (int) $m['quantite'] === 0 ? 'is-panne' : '' ?>">
            <td class="mat-cell-title" data-label="Matériel"><strong><?= e($m['nom']) ?></strong></td>
            <td data-label="Catégorie"><?= e($m['nom_categorie']) ?></td>
            <td data-label="État"><span class="mat-tag <?= matEtatClass($m['etat']) ?>"><?= e($m['etat']) ?></span></td>
            <td class="num" data-label="Prix"><strong><?= e(matPrix($m['prix'])) ?></strong></td>
            <td data-label="Stock"><?= matStockBadge($m) ?></td>
            <td data-label="Mode"><span class="mat-mode <?= e($m['mode_offre']) ?>"><?= e(matModeLabel($m['mode_offre'])) ?></span></td>
            <?php if ($showOwner): ?>
              <td data-label="Propriétaire"><span><?= e($m['prenom_user'] . ' ' . $m['nom_user']) ?><small class="mat-block"><?= e($m['email_user']) ?></small></span></td>
            <?php endif; ?>
            <td class="mat-cell-actions">
              <div class="mat-actions">
                <a class="edit" title="QR code" href="<?= e($qrUrl) ?>?id=<?= (int) $m['id_materiel'] ?>"><?= matIcon('qr') ?><span>QR code</span></a>
                <?php if ((int) $m['archive'] === 1): // RM26 ?>
                <form method="post" action="<?= e($archiveUrl) ?>">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id_materiel'] ?>">
                  <input type="hidden" name="action" value="restaurer">
                  <button type="submit" class="accept" title="Restaurer"><?= matIcon('restore') ?><span>Restaurer</span></button>
                </form>
                <?php else: ?>
                <a class="edit" title="Modifier" href="<?= e($editUrl) ?>?id=<?= (int) $m['id_materiel'] ?>"><?= matIcon('edit') ?><span>Modifier</span></a>
                <?php if ((int) $m['nb_contrats'] > 0): // RM25 : pas de suppression, archivage à la place ?>
                <form method="post" action="<?= e($archiveUrl) ?>" data-confirm="Archiver « <?= e($m['nom']) ?> » ? L'annonce ne sera plus dans la boutique. Ses contrats restent valides et vous pourrez la restaurer." data-confirm-label="Archiver">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id_materiel'] ?>">
                  <input type="hidden" name="action" value="archiver">
                  <button type="submit" class="edit" title="Archiver"><?= matIcon('archive') ?><span>Archiver</span></button>
                </form>
                <?php else: ?>
                <form method="post" action="<?= e($deleteUrl) ?>" data-confirm="Voulez-vous vraiment supprimer « <?= e($m['nom']) ?> »<?= $showOwner ? ' (' . e($m['prenom_user'] . ' ' . $m['nom_user']) . ')' : '' ?> ?" data-confirm-label="Supprimer">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id_materiel'] ?>">
                  <button type="submit" class="delete" title="Supprimer"><?= matIcon('trash') ?><span>Supprimer</span></button>
                </form>
                <?php endif; ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
