<?php
// Champs du formulaire Matériel (ajout par l'agriculteur, modification par l'agriculteur ou l'admin).
// Variables attendues : $values (nom, id_categorie, etat, date_acquisition, prix, quantite, mode_offre, seuil_alerte),
// $errors, $categories
?>
<label>Nom du matériel
  <input type="text" name="nom" maxlength="<?= MaterielController::NOM_MAX ?>" placeholder="ex : Tracteur John Deere 5075E" value="<?= e($values['nom']) ?>" class="<?= matInvalid($errors, 'nom') ?>">
  <?= matError($errors, 'nom') ?>
</label>
<label>Catégorie
  <select name="id_categorie" data-searchable="Rechercher une catégorie…" class="<?= matInvalid($errors, 'id_categorie') ?>">
    <option value="">Choisir…</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id_categorie'] ?>" <?= $values['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
    <?php endforeach; ?>
  </select>
  <?= matError($errors, 'id_categorie') ?>
</label>
<label>État
  <select name="etat" class="<?= matInvalid($errors, 'etat') ?>">
    <option value="">Choisir…</option>
    <?php foreach (MaterielController::ETATS as $etat): ?>
      <option value="<?= e($etat) ?>" <?= $values['etat'] === $etat ? 'selected' : '' ?>><?= e($etat) ?></option>
    <?php endforeach; ?>
  </select>
  <?= matError($errors, 'etat') ?>
</label>
<label>Date d'acquisition
  <input type="date" name="date_acquisition" min="<?= MaterielController::DATE_MIN ?>" max="<?= date('Y-m-d') ?>" value="<?= e($values['date_acquisition']) ?>" class="<?= matInvalid($errors, 'date_acquisition') ?>">
  <?= matError($errors, 'date_acquisition') ?>
</label>

<fieldset class="mat-fieldset">
  <legend>Vente dans la boutique</legend>
  <label>Prix unitaire (TND)
    <input type="text" name="prix" inputmode="decimal" maxlength="12" placeholder="ex : 1200 ou 1200,50" value="<?= e($values['prix']) ?>" class="<?= matInvalid($errors, 'prix') ?>">
    <?= matError($errors, 'prix') ?>
  </label>
  <label>Stock (unités disponibles)
    <input type="number" name="quantite" min="0" max="<?= MaterielController::QUANTITE_MAX ?>" step="1" value="<?= e($values['quantite']) ?>" class="<?= matInvalid($errors, 'quantite') ?>">
    <?= matError($errors, 'quantite') ?>
  </label>
  <label>Les autres agriculteurs peuvent
    <select name="mode_offre" class="<?= matInvalid($errors, 'mode_offre') ?>">
      <option value="">Choisir…</option>
      <?php foreach (MaterielController::MODES as $mode => $label): ?>
        <option value="<?= e($mode) ?>" <?= $values['mode_offre'] === $mode ? 'selected' : '' ?>><?= e($mode === 'vente' ? 'Acheter' : ($mode === 'reservation' ? 'Réserver' : 'Acheter ou réserver')) ?></option>
      <?php endforeach; ?>
    </select>
    <?= matError($errors, 'mode_offre') ?>
  </label>
  <label>Me prévenir quand le stock descend à
    <input type="number" name="seuil_alerte" min="0" max="<?= MaterielController::SEUIL_MAX ?>" step="1" value="<?= e($values['seuil_alerte']) ?>" class="<?= matInvalid($errors, 'seuil_alerte') ?>">
    <span class="mat-hint">Vous recevez aussi une notification quand le stock arrive à 0.</span>
    <?= matError($errors, 'seuil_alerte') ?>
  </label>
</fieldset>
