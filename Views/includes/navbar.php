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
// Cloche de notifications (tout utilisateur connecté) : nombre de non lues + 6 dernières notifications.
// Si la table n'existe pas encore (migration non importée), la cloche reste simplement vide.
$navUnread = 0;
$navSolde = null; // solde en points (null si la migration n'est pas importée : rien n'est affiché)
$navNotifs = [];
if (isset($_SESSION['id_user'])) {
    require_once __DIR__ . '/../../Controllers/NotificationMaterielController.php';
    require_once __DIR__ . '/../../Controllers/SoldeController.php';
    $navSolde = (new SoldeController())->getSolde((int) $_SESSION['id_user']);
    $navNotifController = new NotificationMaterielController();
    $navUnread = $navNotifController->countUnread((int) $_SESSION['id_user']);
    try {
        $navNotifs = $navNotifController->listForUser((int) $_SESSION['id_user'], '', 6);
    } catch (PDOException $e) {
        error_log('AgriTech - cloche notifications : ' . $e->getMessage());
    }
}
if (!function_exists('navTimeAgo')) {
    // « à l'instant », « il y a 5 min », « il y a 3 h », « il y a 2 j », puis la date
    function navTimeAgo(string $datetime): string
    {
        $diff = time() - strtotime($datetime);
        if ($diff < 60) { return "à l'instant"; }
        if ($diff < 3600) { return 'il y a ' . intdiv($diff, 60) . ' min'; }
        if ($diff < 86400) { return 'il y a ' . intdiv($diff, 3600) . ' h'; }
        if ($diff < 7 * 86400) { return 'il y a ' . intdiv($diff, 86400) . ' j'; }
        return date('d/m/Y', strtotime($datetime));
    }
}
// Accueil = index.php à la racine du projet. $basePath mène à Views/, donc la racine est juste au-dessus :
// '' (Views/) -> '../index.php', 'Views/' (index.php) -> 'Views/../index.php', '../' (Views/<module>/) -> '../../index.php'
$homeHref = $logoBase . '../index.php';

// Commandes vocales : [libellé FR, libellé EN, mots FR, mots EN, page à ouvrir].
// Mots en minuscules, sans accents. Les chemins sont relatifs à la page courante, comme les autres liens.
$voiceCommands = [['Accueil', 'Home', ['accueil', 'page d accueil'], ['home', 'home page'], $homeHref]];
if (isset($_SESSION['id_user'])) {
    $voicePages = [
        ['Drones',                  'Drones',               ['drone', 'drones'],                                    ['drone', 'drones'],                       'drones/drones.php'],
        ['Matériel',                'Equipment',            ['materiel', 'boutique', 'magasin'],                    ['equipment', 'shop', 'store'],            'materiel/materiel.php'],
        ['Énergie',                 'Energy',               ['energie', 'electricite'],                             ['energy', 'electricity', 'power'],        'energie/installations.php'],
        ['Mes sources d\'énergie',  'My energy sources',    ['sources', 'mes sources', 'sources d energie'],        ['sources', 'my sources', 'energy sources'], 'energie/sources.php'],
        ['Nouvel enregistrement',   'New record',           ['nouvel enregistrement', 'ajouter un enregistrement'], ['new record', 'add record', 'new entry'], 'energie/add.php'],
        ['Forum',                   'Forum',                ['forum', 'publication', 'publications'],               ['forum', 'posts'],                        'forum/forum.php'],
        ['Plantes',                 'Plants',               ['plante', 'plantes', 'traitement', 'traitements'],     ['plant', 'plants', 'treatment', 'treatments'], 'plantes/plantes.php'],
        ['Notifications',           'Notifications',        ['notification', 'notifications'],                      ['notification', 'notifications'],         'materiel/notifications.php'],
        ['Mon solde',               'My balance',           ['solde', 'mon solde', 'points', 'recharger'],          ['balance', 'my balance', 'points', 'top up'], 'materiel/solde.php'],
        ['Mon profil',              'My profile',           ['profil', 'mon profil', 'mon compte'],                 ['profile', 'my profile', 'my account', 'account'], 'profile.php'],
    ];
    foreach ($voicePages as [$labelFr, $labelEn, $wordsFr, $wordsEn, $entry]) {
        if (file_exists(__DIR__ . '/../' . $entry)) {
            $voiceCommands[] = [$labelFr, $labelEn, $wordsFr, $wordsEn, $logoBase . $entry];
        }
    }
    if (($_SESSION['role'] ?? '') === 'admin') {
        $voiceCommands[] = ['Administration', 'Administration', ['administration', 'admin', 'tableau de bord'], ['administration', 'admin', 'dashboard'], $logoBase . 'admin/dashboard.php'];
    }
    $voiceCommands[] = ['Déconnexion', 'Log out', ['deconnexion', 'deconnecter', 'se deconnecter'], ['logout', 'log out', 'sign out'], $logoBase . 'logout.php'];
} else {
    $voiceCommands[] = ['Connexion', 'Log in', ['connexion', 'se connecter'], ['login', 'log in', 'sign in'], $logoBase . 'login.php'];
    $voiceCommands[] = ['Inscription', 'Sign up', ['inscription', 'creer un compte'], ['register', 'sign up', 'create account'], $logoBase . 'register.php'];
}
$voiceJson = json_encode(array_map(fn ($c) => [
    'label' => ['fr' => $c[0], 'en' => $c[1]],
    'words' => ['fr' => $c[2], 'en' => $c[3]],
    'url'   => $c[4],
], $voiceCommands), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<header class="site-header">
  <div class="bar">
  <a class="brand" href="<?= $homeHref ?>"><img class="brand-logo" src="<?= $logoBase ?>assets/img/logo.png" alt="" width="36" height="36"><span>AgriTech</span></a>
  <?php if (isset($_SESSION['id_user'])): ?>
    <?php if ($navSolde !== null): ?>
      <a class="nav-solde" href="<?= $logoBase ?>materiel/solde.php" title="Mon solde" aria-label="Mon solde : <?= number_format($navSolde, 2, ',', ' ') ?> points"><?= number_format(floor($navSolde), 0, ',', ' ') ?> pts</a>
    <?php endif; ?>
    <details class="notif-menu">
      <summary aria-label="Notifications<?= $navUnread > 0 ? ' (' . $navUnread . ' non lue' . ($navUnread > 1 ? 's' : '') . ')' : '' ?>" title="Notifications">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        <?php if ($navUnread > 0): ?><span class="notif-badge"><?= $navUnread > 99 ? '99+' : $navUnread ?></span><?php endif; ?>
      </summary>
      <div class="notif-dropdown">
        <div class="notif-dropdown-head">
          <strong>Notifications</strong>
          <span><?= $navUnread > 0 ? $navUnread . ' non lue' . ($navUnread > 1 ? 's' : '') : 'Tout est lu' ?></span>
        </div>
        <?php if (count($navNotifs) === 0): ?>
          <p class="notif-dropdown-empty">Aucune notification pour le moment.</p>
        <?php else: ?>
          <ul class="notif-dropdown-list">
            <?php foreach ($navNotifs as $n): ?>
              <li class="<?= htmlspecialchars($n['type'], ENT_QUOTES, 'UTF-8') ?><?= (int) $n['lu'] === 0 ? ' is-unread' : '' ?>">
                <a href="<?= $logoBase ?>materiel/notifications.php">
                  <span class="notif-dot" aria-hidden="true"></span>
                  <span class="notif-text"><?= htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars(navTimeAgo($n['date_notif']), ENT_QUOTES, 'UTF-8') ?></small></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <div class="notif-dropdown-foot">
          <a href="<?= $logoBase ?>materiel/notifications.php">Voir toutes</a>
          <?php if ($navUnread > 0): ?>
            <form method="post" action="<?= $logoBase ?>materiel/notif_action.php">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="lire_tout">
              <input type="hidden" name="retour" value="<?= htmlspecialchars((string) ($_SERVER['REQUEST_URI'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit">Tout marquer comme lu</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </details>
  <?php endif; ?>
  <div class="voice-group">
    <button type="button" id="voice-btn" class="voice-btn" data-commands="<?= htmlspecialchars((string) $voiceJson, ENT_QUOTES, 'UTF-8') ?>" data-name="<?= htmlspecialchars((string) ($_SESSION['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-label="Commande vocale" title="Commande vocale : cliquez puis parlez">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v4M8 22h8"/></svg>
    </button>
    <button type="button" id="voice-help-btn" class="voice-btn voice-small" aria-label="Liste des commandes vocales" aria-expanded="false" title="Liste des commandes">?</button>
    <button type="button" id="voice-lang-btn" class="voice-btn voice-small" aria-label="Langue de la commande vocale" title="Langue : français / English">FR</button>
  </div>
  <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Ouvrir le menu">Menu</button>
  <nav id="main-nav">
    <?php foreach ($modules as $label => [$key, $entry, $full]): ?>
      <?php $exists = file_exists(__DIR__ . '/../' . $entry); ?>
      <a href="<?= $exists ? $logoBase . $entry : '#' ?>" class="<?= navActive($key, $currentPage) ?>"title="<?= $exists ? $full : $full . ' (bientôt disponible)' ?>"<?= $key === $currentPage ? ' aria-current="page"' : '' ?>><?= $label ?></a>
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
