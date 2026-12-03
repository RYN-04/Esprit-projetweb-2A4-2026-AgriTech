<?php
// Champs du formulaire Publication (ajout / modification, agriculteur et admin).
// Variables attendues : $values['contenu'], $errors ; optionnel : $currentImage (nom du fichier actuel), $uploadsUrl
$currentImage = $currentImage ?? null;
?>
<label>Votre message
  <textarea name="contenu" rows="5" maxlength="<?= PublicationController::CONTENU_MAX ?>" placeholder="Posez une question, partagez une astuce…" class="<?= forumInvalid($errors, 'contenu') ?>"><?= e($values['contenu']) ?></textarea>
  <?= forumError($errors, 'contenu') ?>
</label>
<label>Image <span class="forum-hint">(facultative · JPG, PNG ou WEBP · 2 Mo max)</span>
  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="<?= forumInvalid($errors, 'image') ?>">
  <?= forumError($errors, 'image') ?>
</label>
<?php if ($currentImage): ?>
  <div class="forum-current-image">
    <img src="<?= e($uploadsUrl . $currentImage) ?>" alt="Image actuelle de la publication">
    <label class="forum-check"><input type="checkbox" name="supprimer_image" value="1"> Supprimer l'image actuelle</label>
  </div>
<?php endif; ?>
