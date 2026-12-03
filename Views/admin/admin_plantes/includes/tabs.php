<?php // Onglets du module (variable attendue : $tab = 'plantes' | 'traitements') ?>
<nav class="pl-tabs" aria-label="Module plantes et traitements">
  <a href="plantes.php" class="<?= $tab === 'plantes' ? 'active' : '' ?>"<?= $tab === 'plantes' ? ' aria-current="page"' : '' ?>><?= plIcon('leaf') ?>Plantes</a>
  <a href="traitements.php" class="<?= $tab === 'traitements' ? 'active' : '' ?>"<?= $tab === 'traitements' ? ' aria-current="page"' : '' ?>><?= plIcon('drop') ?>Traitements</a>
</nav>
