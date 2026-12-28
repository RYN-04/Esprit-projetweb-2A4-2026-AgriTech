<?php // Formulaire mission admin (mission_add.php et mission_edit.php) ?>
<label>Agriculteur
  <select name="id_user" data-required data-label="L'agriculteur">
    <option value="">— Choisir —</option>
    <?php foreach ($users as $u): ?>
      <option value="<?= (int) $u['id_user'] ?>" <?= (int) $values['id_user'] === (int) $u['id_user'] ? 'selected' : '' ?>><?= e($u['prenom'] . ' ' . $u['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['id_user'])): ?><span class="field-error"><?= e($errors['id_user']) ?></span><?php endif; ?>
</label>
<?php
$apiUrl = '../../drones/api.php';
$assetsDrone = '../../drones/';
require __DIR__ . '/../../../drones/includes/champs.php';
