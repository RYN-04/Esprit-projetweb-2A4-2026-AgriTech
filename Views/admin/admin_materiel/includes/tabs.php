<?php // Onglets du module (variable attendue : $tab = 'materiels' | 'categories') ?>
<nav class="mat-tabs" aria-label="Module matériel">
  <a href="materiels.php" class="<?= $tab === 'materiels' ? 'active' : '' ?>"<?= $tab === 'materiels' ? ' aria-current="page"' : '' ?>><?= matIcon('box') ?>Matériel</a>
  <a href="categories.php" class="<?= $tab === 'categories' ? 'active' : '' ?>"<?= $tab === 'categories' ? ' aria-current="page"' : '' ?>><?= matIcon('tag') ?>Catégories</a>
</nav>
