<?php // Onglets du module (variable attendue : $onglet) ?>
<nav class="drone-tabs" aria-label="Module drones">
  <?php foreach (['missions' => ['drones.php', 'Mes missions'], 'calendrier' => ['calendrier.php', 'Calendrier'], 'verifier' => ['verifier.php', 'Vérifier un rapport'], 'flotte' => ['flotte.php', 'Notre flotte']] as $cle => [$page, $titre]) { ?>
    <a href="<?= $page ?>" class="<?= $onglet === $cle ? 'active' : '' ?>"><?= $titre ?></a>
  <?php } ?>
</nav>
