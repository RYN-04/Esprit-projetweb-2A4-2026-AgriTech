<?php
// Champs du formulaire Matériel (ajout / modification, agriculteur et admin).
// Variables attendues : $values, $errors, $categories ; optionnel : $owners (admin, ajout uniquement : choix du propriétaire)
$owners = $owners ?? null;
?>
<?php if ($owners !== null): ?>
  <label>Propriétaire
    <select name="id_user" data-searchable="Rechercher un propriétaire…" class="<?= matInvalid($errors, 'id_user') ?>">
      <option value="">Choisir…</option>
      <?php foreach ($owners as $o): ?>
        <option value="<?= (int) $o['id_user'] ?>" <?= $values['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom'] . ' (' . $o['email'] . ')') ?></option>
      <?php endforeach; ?>
    </select>
    <?= matError($errors, 'id_user') ?>
  </label>
<?php endif; ?>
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
