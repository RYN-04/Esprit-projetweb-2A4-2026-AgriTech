<?php
// Champs du formulaire Traitement (ajout / modification, agriculteur et admin).
// Variables attendues : $values, $errors ;
//   $planteChoices : liste de plantes à choisir (ajout) — chaque ligne : id_plante, nom (+ prenom, nom_user pour l'admin)
//   $fixedPlante   : plante verrouillée (modification) — ligne avec nom ; la plante d'un traitement ne change pas
$planteChoices = $planteChoices ?? null;
$fixedPlante = $fixedPlante ?? null;
$showOwner = $showOwner ?? false;
?>
<?php if ($fixedPlante !== null): ?>
  <input type="hidden" name="id_plante" value="<?= (int) $values['id_plante'] ?>">
  <p class="pl-fixed"><span>Plante</span><strong><?= e($fixedPlante['nom']) ?></strong></p>
<?php else: ?>
  <label>Plante
    <select name="id_plante" class="<?= plInvalid($errors, 'id_plante') ?>">
      <option value="">Choisir…</option>
      <?php foreach ($planteChoices as $c): ?>
        <option value="<?= (int) $c['id_plante'] ?>" <?= $values['id_plante'] === (string) $c['id_plante'] ? 'selected' : '' ?>><?= e($c['nom'] . ($showOwner ? ' — ' . $c['prenom'] . ' ' . $c['nom_user'] : '')) ?></option>
      <?php endforeach; ?>
    </select>
    <?= plError($errors, 'id_plante') ?>
  </label>
<?php endif; ?>
<label>Description du traitement
  <textarea name="description" rows="3" maxlength="<?= PlanteController::DESC_TRAITEMENT_MAX ?>" placeholder="ex : Pulvérisation préventive contre le mildiou" class="<?= plInvalid($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
  <?= plError($errors, 'description') ?>
</label>
<label>Statut
  <select name="statut" class="<?= plInvalid($errors, 'statut') ?>">
    <option value="">Choisir…</option>
    <?php foreach (PlanteController::STATUTS as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $values['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <?= plError($errors, 'statut') ?>
</label>
<label>Date <span class="pl-hint">(planifié : aujourd'hui ou plus tard · effectué : aujourd'hui ou avant)</span>
  <input type="date" name="date_traitement" value="<?= e($values['date_traitement']) ?>" class="<?= plInvalid($errors, 'date_traitement') ?>">
  <?= plError($errors, 'date_traitement') ?>
</label>
