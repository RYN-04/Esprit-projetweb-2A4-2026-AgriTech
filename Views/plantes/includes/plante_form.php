<?php
// Champs du formulaire Plante (ajout / modification, agriculteur et admin).
// Variables attendues : $values, $errors ; optionnel : $owners (admin, ajout uniquement : choix du propriétaire)
$owners = $owners ?? null;
?>
<?php if ($owners !== null): ?>
  <label>Agriculteur
    <select name="id_user" class="<?= plInvalid($errors, 'id_user') ?>">
      <option value="">Choisir…</option>
      <?php foreach ($owners as $o): ?>
        <option value="<?= (int) $o['id_user'] ?>" <?= $values['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom'] . ' (' . $o['email'] . ')') ?></option>
      <?php endforeach; ?>
    </select>
    <?= plError($errors, 'id_user') ?>
  </label>
<?php endif; ?>
<label>Nom de la plante
  <input type="text" name="nom" maxlength="<?= PlanteController::NOM_MAX ?>" placeholder="ex : Tomates cerises" value="<?= e($values['nom']) ?>" class="<?= plInvalid($errors, 'nom') ?>">
  <?= plError($errors, 'nom') ?>
</label>
<label>Type
  <select name="type" class="<?= plInvalid($errors, 'type') ?>">
    <option value="">Choisir…</option>
    <?php foreach (PlanteController::TYPES as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $values['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <?= plError($errors, 'type') ?>
</label>
<label>Description <span class="pl-hint">(facultative)</span>
  <textarea name="description" rows="3" maxlength="<?= PlanteController::DESC_PLANTE_MAX ?>" placeholder="ex : Serre n°2, variété précoce" class="<?= plInvalid($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
  <?= plError($errors, 'description') ?>
</label>
