<?php
// Champs du formulaire Commentaire (agriculteur et admin).
// Variables attendues : $values['contenu'], $errors ; optionnel (admin, ajout) : $publicationsChoices = liste de publications
$publicationsChoices = $publicationsChoices ?? null;
?>
<?php if ($publicationsChoices !== null): ?>
  <label>Publication
    <select name="id_publication" class="<?= forumInvalid($errors, 'id_publication') ?>">
      <option value="">Choisir…</option>
      <?php foreach ($publicationsChoices as $p): ?>
        <option value="<?= (int) $p['id_publication'] ?>" <?= $values['id_publication'] === (string) $p['id_publication'] ? 'selected' : '' ?>>#<?= (int) $p['id_publication'] ?> · <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e(forumExcerpt($p['contenu'], 50)) ?></option>
      <?php endforeach; ?>
    </select>
    <?= forumError($errors, 'id_publication') ?>
  </label>
<?php endif; ?>
<label>Commentaire
  <textarea name="contenu" rows="3" maxlength="<?= CommentaireController::CONTENU_MAX ?>" placeholder="Votre réponse…" class="<?= forumInvalid($errors, 'contenu') ?>"><?= e($values['contenu']) ?></textarea>
  <?= forumError($errors, 'contenu') ?>
</label>
