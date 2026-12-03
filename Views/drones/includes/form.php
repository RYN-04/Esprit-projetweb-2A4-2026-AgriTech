<?php // Champs du formulaire "ma mission" (drones.php et edit.php). Variables : $values, $errors, $drones ?>
<label>Drone
  <select name="id_drone" data-required data-label="Le drone">
    <option value="">— Choisir —</option>
    <?php foreach ($drones as $d): ?>
      <option value="<?= (int) $d['id_drone'] ?>" <?= (int) $values['id_drone'] === (int) $d['id_drone'] ? 'selected' : '' ?>><?= e($d['nom_drone'] . ' (' . $d['etat'] . ')') ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['id_drone'])): ?><span class="field-error"><?= e($errors['id_drone']) ?></span><?php endif; ?>
</label>
<label>Date de la mission
  <input type="date" name="date_mission" value="<?= e($values['date_mission']) ?>" min="2020-01-01" data-required data-date data-label="La date">
  <?php if (isset($errors['date_mission'])): ?><span class="field-error"><?= e($errors['date_mission']) ?></span><?php endif; ?>
</label>
<label>Zone
  <input type="text" name="zone" value="<?= e($values['zone']) ?>" placeholder="ex : Parcelle Nord" data-required data-min="2" data-max="150" data-label="La zone">
  <?php if (isset($errors['zone'])): ?><span class="field-error"><?= e($errors['zone']) ?></span><?php endif; ?>
</label>
<label>Statut
  <select name="statut" data-required data-label="Le statut">
    <option value="">— Choisir —</option>
    <?php foreach (MissionDroneController::STATUTS as $s): ?>
      <option value="<?= e($s) ?>" <?= $values['statut'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['statut'])): ?><span class="field-error"><?= e($errors['statut']) ?></span><?php endif; ?>
</label>
