<?php // Onglets du module (variable attendue : $tab = 'materiels' | 'categories') ?>
<nav class="mat-tabs" aria-label="Module matériel">
  <a href="materiels.php" class="<?= $tab === 'materiels' ? 'active' : '' ?>">Matériel</a>
  <a href="categories.php" class="<?= $tab === 'categories' ? 'active' : '' ?>">Catégories</a>
</nav>
