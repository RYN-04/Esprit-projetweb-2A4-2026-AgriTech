<?php // Champs du formulaire drone (add.php et edit.php). Variables : $values, $errors ?>
<label>Nom du drone
  <input type="text" name="nom_drone" value="<?= e($values['nom_drone']) ?>" data-required data-min="2" data-max="100" data-label="Le nom">
  <?php if (isset($errors['nom_drone'])): ?><span class="field-error"><?= e($errors['nom_drone']) ?></span><?php endif; ?>
</label>
<label>Modèle
  <input type="text" name="modele" value="<?= e($values['modele']) ?>" data-required data-min="2" data-max="100" data-label="Le modèle">
  <?php if (isset($errors['modele'])): ?><span class="field-error"><?= e($errors['modele']) ?></span><?php endif; ?>
</label>
<label>État
  <select name="etat" data-required data-label="L'état">
    <option value="">— Choisir —</option>
    <?php foreach (DroneController::ETATS as $etat): ?>
      <option value="<?= e($etat) ?>" <?= $values['etat'] === $etat ? 'selected' : '' ?>><?= e($etat) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['etat'])): ?><span class="field-error"><?= e($errors['etat']) ?></span><?php endif; ?>
</label>
