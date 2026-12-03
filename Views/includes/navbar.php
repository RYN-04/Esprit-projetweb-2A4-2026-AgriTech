<?php
// Navbar GLOBALE : index, login, register.
// La page qui l'inclut doit inclure Views/includes/session.php tout en haut (avant le HTML).
// Chaque module a sa propre navbar dans <module>/includes/navbar.php
$currentPage = $currentPage ?? '';

function navActive($page, $currentPage) {
    return $page === $currentPage ? 'active' : '';
}

// Modules : label => page d'entrée (relative à Views/).
// Tant que la page d'entrée n'existe pas, le lien reste "#" ; il s'active tout seul
// dès que le coéquipier crée le fichier.
$modules = [
    'Drones agricoles'      => ['drones',   'drones/drones.php',          'Gestion des drones agricoles'],
    'Matériel agricole'     => ['materiel', 'materiel/materiel.php',      'Gestion du matériel agricole'],
    'Énergie'               => ['energie',  'energie/installations.php',  'Gestion de l’énergie durable et non durable'],
    'Forum'                 => ['forum',    'forum/forum.php',            'Forum agricole'],
    'Plantes et traitements'=> ['plantes',  'plantes/plantes.php',        'Gestion des plantes et des traitements'],
];
$logoBase = $basePath ?? '';
// Pastille du module Matériel : notifications non lues de la boutique (agriculteur connecté uniquement)
$navBadges = [];
if (isset($_SESSION['id_user']) && ($_SESSION['role'] ?? '') === 'agriculteur') {
    require_once __DIR__ . '/../../Controllers/NotificationMaterielController.php';
    $navBadges['materiel'] = (new NotificationMaterielController())->countUnread((int) $_SESSION['id_user']);
}
// Accueil = index.php à la racine du projet. $basePath mène à Views/, donc la racine est juste au-dessus :
// '' (Views/) -> '../index.php', 'Views/' (index.php) -> 'Views/../index.php', '../' (Views/<module>/) -> '../../index.php'
$homeHref = $logoBase . '../index.php';
?>
<header class="site-header">
  <div class="bar">
  <a class="brand" href="<?= $homeHref ?>"><img class="brand-logo" src="<?= $logoBase ?>assets/img/logo.png" alt="" width="36" height="36"><span>AgriTech</span></a>
  <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Ouvrir le menu">Menu</button>
  <nav id="main-nav">
    <?php foreach ($modules as $label => [$key, $entry, $full]): ?>
      <?php $exists = file_exists(__DIR__ . '/../' . $entry); ?>
      <a href="<?= $exists ? $logoBase . $entry : '#' ?>" class="<?= navActive($key, $currentPage) ?>"title="<?= $exists ? $full : $full . ' (bientôt disponible)' ?>"<?= $key === $currentPage ? ' aria-current="page"' : '' ?>><?= $label ?><?php if (!empty($navBadges[$key])): ?> <span class="nav-badge" title="<?= (int) $navBadges[$key] ?> notification(s) non lue(s)"><?= (int) $navBadges[$key] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <span class="nav-sep" aria-hidden="true"></span>
    <?php if (isset($_SESSION['id_user'])): ?>
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="<?= $logoBase ?>admin/dashboard.php">Administration</a>
      <?php endif; ?>
      <details class="user-menu">
        <summary aria-label="Mon compte" title="Mon compte">
          <?php if (!empty($_SESSION['photo'])): ?>
            <img class="nav-avatar" src="<?= $logoBase ?>uploads/avatars/<?= htmlspecialchars(basename($_SESSION['photo']), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32">
          <?php else: ?>
            <span class="nav-avatar nav-avatar-initial" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['prenom'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <ul class="user-list">
          <li>
            <a href="<?= $logoBase ?>profile.php" class="<?= navActive('profile', $currentPage) ?>" title="Mon profil" aria-label="Mon profil">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
            </a>
          </li>
          <li>
            <a href="<?= $logoBase ?>logout.php" class="logout" title="Déconnexion" aria-label="Déconnexion">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
            </a>
          </li>
        </ul>
      </details>
    <?php else: ?>
      <a href="<?= $logoBase ?>login.php" class="<?= navActive('login', $currentPage) ?>">Connexion</a>
      <a href="<?= $logoBase ?>register.php" class="nav-cta <?= navActive('register', $currentPage) ?>">Inscription</a>
    <?php endif; ?>
  </nav>
  </div>
</header>
