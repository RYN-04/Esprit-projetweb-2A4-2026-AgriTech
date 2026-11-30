<?php
// Formulaire partagé par add.php et edit.php.
// Variables attendues : $action, $values, $errors, $energies, $submitLabel, $idHidden (?int)
?>
<form method="post" action="<?= e($action) ?>" novalidate data-energie-form="record" class="en-form">
  <?= csrfField() ?>
  <?php if ($idHidden !== null): ?>
    <input type="hidden" name="id" value="<?= (int) $idHidden ?>">
  <?php endif; ?>

  <label>Type d'opération
    <select name="type_operation" class="<?= invalidClass($errors, 'type_operation') ?>">
      <option value="">Choisir…</option>
      <?php foreach (EnergieController::TYPES_OPERATION as $type): ?>
        <option value="<?= e($type) ?>" <?= $values['type_operation'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
      <?php endforeach; ?>
    </select>
    <?= fieldError($errors, 'type_operation') ?>
  </label>

  <label>Source d'énergie
    <select name="id_energie" class="<?= invalidClass($errors, 'id_energie') ?>">
      <option value="">Choisir…</option>
      <?php $groupe = null; foreach ($energies as $en): ?>
        <?php if ($groupe !== $en['nom_categorie']): ?>
          <?= $groupe !== null ? '</optgroup>' : '' ?>
          <optgroup label="<?= e($en['nom_categorie']) ?>">
          <?php $groupe = $en['nom_categorie']; ?>
        <?php endif; ?>
        <option value="<?= (int) $en['id_energie'] ?>" <?= $values['id_energie'] === (string) $en['id_energie'] ? 'selected' : '' ?>><?= e($en['nom_energie']) ?></option>
      <?php endforeach; ?>
      <?= $groupe !== null ? '</optgroup>' : '' ?>
    </select>
    <?= fieldError($errors, 'id_energie') ?>
  </label>

  <label>Quantité (kWh)
    <input type="text" name="quantite" inputmode="decimal" autocomplete="off" placeholder="ex : 125,50" value="<?= e($values['quantite']) ?>" class="<?= invalidClass($errors, 'quantite') ?>">
    <?= fieldError($errors, 'quantite') ?>
  </label>

  <label>Date
    <input type="date" name="date_operation" max="<?= e(date('Y-m-d')) ?>" value="<?= e($values['date_operation']) ?>" class="<?= invalidClass($errors, 'date_operation') ?>">
    <?= fieldError($errors, 'date_operation') ?>
  </label>

  <div class="en-form-buttons">
    <button type="submit"><?= e($submitLabel) ?></button>
    <a class="button outline" href="installations.php">Annuler</a>
  </div>
</form>
