<?php // Compteurs de la flotte. Variable attendue : $compteurs ?>
<dl class="compteurs">
  <?php foreach ($compteurs as $titre => $nombre) { ?>
    <div><dt><?= e($titre) ?></dt><dd><?= (int) $nombre ?></dd></div>
  <?php } ?>
</dl>
