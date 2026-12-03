<?php // Onglets du module (variable attendue : $tab = 'publications' | 'commentaires') ?>
<nav class="forum-tabs" aria-label="Module forum">
  <a href="publications.php" class="<?= $tab === 'publications' ? 'active' : '' ?>"<?= $tab === 'publications' ? ' aria-current="page"' : '' ?>>Publications</a>
  <a href="commentaires.php" class="<?= $tab === 'commentaires' ? 'active' : '' ?>"<?= $tab === 'commentaires' ? ' aria-current="page"' : '' ?>>Commentaires</a>
</nav>
