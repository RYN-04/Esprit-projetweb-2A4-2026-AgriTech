<?php
// Champs communs d'une mission.
// Variables : $values, $errors, $drones, $statuts, $apiUrl, $assetsDrone (chemin vers Views/drones/), $missionId
$erreurChamp = fn (string $n) => isset($errors[$n]) ? '<span class="field-error">' . e($errors[$n]) . '</span>' : '';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script>
<script src="<?= $assetsDrone ?>mission.js?v=<?= @filemtime(__DIR__ . '/../mission.js') ?>" defer></script>

<div class="mission-champs" data-api="<?= e($apiUrl) ?>" data-mission="<?= (int) $missionId ?>">
  <label>Type de mission
    <select name="type_mission" data-required data-label="Le type">
      <?php foreach (DroneController::TYPES_MISSION as $t): ?>
        <option value="<?= e($t) ?>" <?= $values['type_mission'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
      <?php endforeach; ?>
    </select>
    <?= $erreurChamp('type_mission') ?>
  </label>
  <label>Date de la mission
    <input type="date" name="date_mission" value="<?= e($values['date_mission']) ?>" min="2020-01-01" data-required data-date data-label="La date">
    <?= $erreurChamp('date_mission') ?>
  </label>
  <label>Zone (nom)
    <input type="text" name="zone" value="<?= e($values['zone']) ?>" placeholder="ex : Parcelle Nord" data-required data-min="2" data-max="150" data-label="La zone">
    <?= $erreurChamp('zone') ?>
  </label>

  <div class="bloc">
    <p>Cliquez sur la carte pour dessiner la parcelle (3 points au minimum, facultatif).</p>
    <div class="carte" aria-label="Carte de la parcelle"></div>
    <div class="carte-actions">
      <button type="button" class="petit" data-carte="annuler">Retirer le dernier point</button>
      <button type="button" class="petit" data-carte="effacer">Effacer la zone</button>
      <button type="button" class="petit" data-carte="position">Ma position</button>
    </div>
    <input type="hidden" name="polygone" value="<?= e($values['polygone']) ?>">
    <p class="mesure" aria-live="polite"></p>
    <p class="meteo" aria-live="polite"></p>
    <?= $erreurChamp('polygone') ?>
  </div>

  <label>Drone
    <select name="id_drone" data-required data-label="Le drone">
      <option value="">— Choisir —</option>
      <?php foreach ($drones as $d): ?>
        <option value="<?= (int) $d['id_drone'] ?>" <?= (int) $values['id_drone'] === (int) $d['id_drone'] ? 'selected' : '' ?>><?= e($d['nom_drone'] . ' — ' . $d['etat'] . ' — ' . str_replace(',', ', ', $d['types_mission']) . ' (max ' . (float) $d['surface_max_ha'] . ' ha)') ?></option>
      <?php endforeach; ?>
    </select>
    <?= $erreurChamp('id_drone') ?>
  </label>
  <div class="bloc">
    <button type="button" class="petit" data-recommander>Recommander un drone</button>
    <p class="reco" aria-live="polite"></p>
  </div>

  <?php if ((int) $missionId > 0): // le statut ne se choisit qu'à la modification ?>
  <label>Statut
    <select name="statut" data-required data-label="Le statut">
      <?php foreach ($statuts as $s): ?>
        <option value="<?= e($s) ?>" <?= $values['statut'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
    <?= $erreurChamp('statut') ?>
  </label>
  <?php endif; ?>
</div>
