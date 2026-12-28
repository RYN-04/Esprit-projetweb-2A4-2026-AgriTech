<?php
// Formulaire partagé par categorie_add.php et categorie_edit.php.
// Variables attendues : $action, $values, $errors, $submitLabel, $idHidden (?int)
?>
<form method="post" action="<?= e($action) ?>" novalidate data-energie-form="categorie" class="en-form">
  <?= csrfField() ?>
  <?php if ($idHidden !== null): ?>
    <input type="hidden" name="id" value="<?= (int) $idHidden ?>">
  <?php endif; ?>

  <label>Nom de la catégorie
    <input type="text" name="nom_categorie" maxlength="100" placeholder="ex : Durable" value="<?= e($values['nom_categorie']) ?>" class="<?= invalidClass($errors, 'nom_categorie') ?>">
    <?= fieldError($errors, 'nom_categorie') ?>
  </label>

  <div class="en-form-buttons">
    <button type="submit"><?= e($submitLabel) ?></button>
    <a class="button outline" href="categories.php">Annuler</a>
  </div>
</form>
