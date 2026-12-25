<?php // Tableau des mouvements de points (Mon solde + admin). Variables attendues : $mouvements, $avecUtilisateur (bool). ?>
<?php if (count($mouvements) === 0): ?>
  <div class="mat-empty-state">
    <span class="mat-empty-icon"><?= matIcon('wallet') ?></span>
    <p>Aucun mouvement de points à afficher.</p>
  </div>
<?php else: ?>
  <div class="mat-table-wrap">
    <table class="mat-table mat-responsive">
      <thead>
        <tr>
          <th scope="col">Opération</th>
          <?php if ($avecUtilisateur): ?><th scope="col">Utilisateur</th><?php endif; ?>
          <th scope="col">Type</th>
          <th scope="col">Date</th>
          <th scope="col" class="num">Points</th>
          <th scope="col" class="num">Solde après</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($mouvements as $mv): ?>
          <tr>
            <td class="mat-cell-title" data-label="Opération"><strong><?= e($mv['libelle']) ?></strong></td>
            <?php if ($avecUtilisateur): ?><td data-label="Utilisateur"><span><?= e($mv['prenom'] . ' ' . $mv['nom']) ?><small class="mat-block"><?= e($mv['email']) ?></small></span></td><?php endif; ?>
            <td data-label="Type"><span class="mat-mvt <?= e($mv['type']) ?>"><?= e(SoldeController::TYPES[$mv['type']]) ?></span></td>
            <td data-label="Date"><?= e(date('d/m/Y H:i', strtotime($mv['date_mouvement']))) ?></td>
            <td class="num" data-label="Points"><strong class="<?= (float) $mv['montant'] > 0 ? 'mat-plus' : 'mat-moins' ?>"><?= (float) $mv['montant'] > 0 ? '+' : '−' ?><?= e(number_format(abs((float) $mv['montant']), 2, ',', ' ')) ?></strong></td>
            <td class="num" data-label="Solde après"><?= e(number_format((float) $mv['solde_apres'], 2, ',', ' ')) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
