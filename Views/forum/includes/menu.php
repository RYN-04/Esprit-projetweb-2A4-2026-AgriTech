<?php
// Menu « ⋯ » (Modifier / Supprimer) d'une publication ou d'un commentaire. Aucun JavaScript pour l'ouvrir : balise <details>.
// Variables attendues : $menuEditUrl, $menuDeleteAction (page POST), $menuId (id à supprimer), $menuConfirm (texte de confirmation)
?>
<details class="forum-menu">
  <summary title="Options" aria-label="Options">⋯</summary>
  <div class="forum-menu-list">
    <a href="<?= e($menuEditUrl) ?>">Modifier</a>
    <form method="post" action="<?= e($menuDeleteAction) ?>" data-confirm="<?= e($menuConfirm) ?>" data-confirm-label="Supprimer">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int) $menuId ?>">
      <button type="submit" class="delete">Supprimer</button>
    </form>
  </div>
</details>
