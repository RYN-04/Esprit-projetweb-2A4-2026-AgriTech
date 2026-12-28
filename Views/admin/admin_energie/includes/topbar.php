<?php $adminUnread = (new NotificationMaterielController())->countUnread((int) $_SESSION['id_user']); ?>
<header class="topbar">
  <h2>Espace administrateur</h2>
  <nav>
    <a href="../../materiel/notifications.php">Notifications<?php if ($adminUnread > 0): ?> <span class="en-badge"><?= $adminUnread > 99 ? '99+' : $adminUnread ?></span><?php endif; ?></a>
    <a href="../../../index.php">Voir le site</a>
    <a href="../../logout.php">Déconnexion</a>
  </nav>
</header>
