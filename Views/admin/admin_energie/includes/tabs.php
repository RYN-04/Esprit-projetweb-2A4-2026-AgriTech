<?php
// Onglets du module Énergie (admin). Variable attendue : $tab ('sources' | 'categories')
?>
<nav class="en-tabs" aria-label="Énergie">
  <a href="energies.php" class="<?= $tab === 'sources' ? 'active' : '' ?>">Sources d'énergie</a>
  <a href="categories.php" class="<?= $tab === 'categories' ? 'active' : '' ?>">Catégories</a>
</nav>
