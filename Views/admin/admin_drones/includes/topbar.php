<?php // Barre du haut + onglets Drones / Missions (variable attendue : $tab = 'drones' | 'missions') ?>
<header class="topbar">
  <h2>Espace administrateur</h2>
  <nav>
    <a href="../../../index.php">Voir le site</a>
    <a href="../../logout.php">Déconnexion</a>
  </nav>
</header>
<nav class="drone-tabs" aria-label="Module drones">
  <a href="drones.php" class="<?= $tab === 'drones' ? 'active' : '' ?>">Drones</a>
  <a href="missions.php" class="<?= $tab === 'missions' ? 'active' : '' ?>">Missions</a>
  <a href="calendrier.php" class="<?= $tab === 'calendrier' ? 'active' : '' ?>">Calendrier</a>
  <a href="stats.php" class="<?= $tab === 'stats' ? 'active' : '' ?>">Statistiques</a>
</nav>
