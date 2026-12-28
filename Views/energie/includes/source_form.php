<?php
// Formulaire partagé : ajout / modification d'une source d'énergie (agriculteur et admin).
// Variables attendues : $action, $values, $errors, $categories, $submitLabel, $cancelHref, $idHidden (?int)
// Le choix « Autres » (dernier de la liste) fait apparaître un champ pour écrire une nouvelle catégorie.
$showAutre = $values['id_categorie'] === EnergieController::AUTRES;
?>
<form method="post" action="<?= e($action) ?>" novalidate data-energie-form="energie" class="en-form">
  <?= csrfField() ?>
  <?php if ($idHidden !== null): ?>
    <input type="hidden" name="id" value="<?= (int) $idHidden ?>">
  <?php endif; ?>

  <label>Nom de la source
    <input type="text" name="nom_energie" maxlength="100" placeholder="ex : Panneaux solaires" value="<?= e($values['nom_energie']) ?>" class="<?= invalidClass($errors, 'nom_energie') ?>">
    <?= fieldError($errors, 'nom_energie') ?>
  </label>

  <label>Catégorie
    <select name="id_categorie" class="<?= invalidClass($errors, 'id_categorie') ?>">
      <option value="">Choisir…</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id_categorie'] ?>" <?= $values['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
      <?php endforeach; ?>
      <option value="<?= e(EnergieController::AUTRES) ?>" <?= $showAutre ? 'selected' : '' ?>>Autres…</option>
    </select>
    <?= fieldError($errors, 'id_categorie') ?>
  </label>

  <label class="js-autre" <?= $showAutre ? '' : 'hidden' ?>>Nom de la nouvelle catégorie
    <input type="text" name="nouvelle_categorie" maxlength="100" placeholder="ex : Hybride" value="<?= e($values['nouvelle_categorie']) ?>" class="<?= invalidClass($errors, 'nouvelle_categorie') ?>">
    <?= fieldError($errors, 'nouvelle_categorie') ?>
  </label>
  <noscript><style>.js-autre[hidden] { display: block; }</style></noscript>

  <label>Type
    <input type="text" name="type" maxlength="50" list="types-energie" placeholder="ex : Électrique, Carburant" value="<?= e($values['type']) ?>" class="<?= invalidClass($errors, 'type') ?>">
    <datalist id="types-energie">
      <option value="Électrique"><option value="Thermique"><option value="Carburant">
    </datalist>
    <?= fieldError($errors, 'type') ?>
  </label>

  <div class="en-form-buttons">
    <button type="submit"><?= e($submitLabel) ?></button>
    <a class="button outline" href="<?= e($cancelHref) ?>">Annuler</a>
  </div>
</form>
