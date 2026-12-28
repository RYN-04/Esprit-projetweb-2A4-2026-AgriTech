<?php // Champs du formulaire drone (add.php et edit.php). Variables : $values, $errors ?>
<label>Nom du drone
  <input type="text" name="nom_drone" value="<?= e($values['nom_drone']) ?>" data-required data-min="2" data-max="100" data-label="Le nom">
  <?php if (isset($errors['nom_drone'])): ?><span class="field-error"><?= e($errors['nom_drone']) ?></span><?php endif; ?>
</label>
<label>Modèle
  <input type="text" name="modele" value="<?= e($values['modele']) ?>" data-required data-min="2" data-max="100" data-label="Le modèle">
  <?php if (isset($errors['modele'])): ?><span class="field-error"><?= e($errors['modele']) ?></span><?php endif; ?>
</label>
<label>Type d'usage
  <select name="type_usage" data-required data-label="Le type d'usage">
    <?php foreach (DroneController::TYPES_USAGE as $u): ?>
      <option value="<?= e($u) ?>" <?= $values['type_usage'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['type_usage'])): ?><span class="field-error"><?= e($errors['type_usage']) ?></span><?php endif; ?>
</label>
<label>Description détaillée
  <textarea name="description" rows="6" maxlength="2000"><?= e($values['description']) ?></textarea>
  <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
</label>
<?php if ($photoActuelle !== null): ?>
  <img class="photo-apercu" src="../../uploads/drones/<?= e($photoActuelle) ?>" alt="Photo actuelle du drone">
  <label class="ligne-case"><input type="checkbox" name="retirer_photo" value="1"> Supprimer la photo</label>
<?php endif; ?>
<label><?= $photoActuelle === null ? 'Photo' : 'Remplacer la photo' ?> (JPG, PNG ou WebP, 2 Mo max)
  <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
  <?php if (isset($errors['photo'])): ?><span class="field-error"><?= e($errors['photo']) ?></span><?php endif; ?>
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
<fieldset data-types>
  <legend>Types de mission</legend>
  <?php foreach (DroneController::TYPES_MISSION as $t): ?>
    <label><input type="checkbox" name="types_mission[]" value="<?= e($t) ?>" <?= in_array($t, $types, true) ? 'checked' : '' ?>> <?= e($t) ?></label>
  <?php endforeach; ?>
  <?php if (isset($errors['types_mission'])): ?><span class="field-error"><?= e($errors['types_mission']) ?></span><?php endif; ?>
</fieldset>
<label>Surface maximale par mission (ha)
  <input type="number" name="surface_max_ha" step="0.5" value="<?= e($values['surface_max_ha']) ?>" data-required data-nombre="0.5,1000" data-label="La surface">
  <?php if (isset($errors['surface_max_ha'])): ?><span class="field-error"><?= e($errors['surface_max_ha']) ?></span><?php endif; ?>
</label>
<label>Missions avant révision
  <input type="number" name="seuil_revision" step="1" value="<?= e($values['seuil_revision']) ?>" data-required data-nombre="1,500" data-label="Le seuil">
  <?php if (isset($errors['seuil_revision'])): ?><span class="field-error"><?= e($errors['seuil_revision']) ?></span><?php endif; ?>
</label>
