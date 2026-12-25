<?php // Onglets du module (variable attendue : $tab = 'materiels' | 'commandes' | 'categories') ?>
<nav class="mat-tabs" aria-label="Module matériel">
  <a href="materiels.php" class="<?= $tab === 'materiels' ? 'active' : '' ?>"<?= $tab === 'materiels' ? ' aria-current="page"' : '' ?>><?= matIcon('box') ?>Annonces</a>
  <a href="commandes.php" class="<?= $tab === 'commandes' ? 'active' : '' ?>"<?= $tab === 'commandes' ? ' aria-current="page"' : '' ?>><?= matIcon('cart') ?>Commandes</a>
  <a href="categories.php" class="<?= $tab === 'categories' ? 'active' : '' ?>"<?= $tab === 'categories' ? ' aria-current="page"' : '' ?>><?= matIcon('tag') ?>Catégories</a>
  <a href="../../materiel/verifier.php"><?= matIcon('shield') ?>Vérifier un QR code</a>
</nav>
