<?php
// PAGE : liste des utilisateurs (avec boutons Modifier / Supprimer)

require_once __DIR__ . '/../../includes/session.php';

// Seul l'admin a le droit d'etre ici (sinon : login ou page 403)
requireRole('admin');

$pageTitle = 'Utilisateurs - AgriTech';
$currentPage = 'users';
$base = '../';   // cette page est dans un sous-dossier de admin/

// Recherche, filtres et tri (lus dans l'adresse ; le controller verifie les valeurs)
$controller = new UserController();
$recherche = trim($_GET['q'] ?? '');
$filtreRole = $_GET['role'] ?? '';
$filtreStatut = $_GET['statut'] ?? '';
$tri = $_GET['tri'] ?? '';
$ordre = (($_GET['ordre'] ?? '') === 'desc') ? 'desc' : 'asc';
$users = $controller->listUsersFiltered($recherche, $filtreRole, $filtreStatut, $tri, $ordre);

// Lien d'un titre de colonne : garde la recherche et les filtres, inverse l'ordre si on reclique
function lienTri($colonne, $label)
{
    global $recherche, $filtreRole, $filtreStatut, $tri, $ordre;
    $nouvelOrdre = ($tri === $colonne && $ordre === 'asc') ? 'desc' : 'asc';
    $params = ['q' => $recherche, 'role' => $filtreRole, 'statut' => $filtreStatut, 'tri' => $colonne, 'ordre' => $nouvelOrdre];
    $fleche = ($tri === $colonne) ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="users.php?' . htmlspecialchars(http_build_query($params), ENT_QUOTES, 'UTF-8') . '">' . $label . $fleche . '</a>';
}

// Message affiche apres une action (ajout, modification, suppression)
$message = '';
if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'ajoute')   { $message = 'Utilisateur ajouté.'; }
    if ($_GET['ok'] === 'modifie')  { $message = 'Utilisateur modifié.'; }
    if ($_GET['ok'] === 'supprime') { $message = 'Utilisateur supprimé.'; }
    if ($_GET['ok'] === 'active')   { $message = 'Compte activé.'; }
    if ($_GET['ok'] === 'archive')  { $message = 'Compte archivé : il est désactivé et ses contrats restent valides. Retrouvez-le avec le filtre « Archivé ».'; }
    if ($_GET['ok'] === 'restaure') { $message = 'Compte restauré. Il est encore désactivé : cliquez sur « Activer » pour permettre la connexion.'; }
    if ($_GET['ok'] === 'desactive') { $message = 'Compte désactivé.'; }
}
$erreur = '';
if (isset($_GET['erreur'])) {
    if ($_GET['erreur'] === 'self')        { $erreur = 'Vous ne pouvez pas supprimer votre propre compte.'; }
    if ($_GET['erreur'] === 'contrats')    { $erreur = 'Impossible de supprimer cet utilisateur : des contrats de matériel sont liés à son compte et doivent rester vérifiables. Archivez plutôt son compte.'; }
    if ($_GET['erreur'] === 'archive')     { $erreur = 'Ce compte est archivé : restaurez-le d\'abord.'; }
    if ($_GET['erreur'] === 'points')      { $erreur = 'Impossible de supprimer cet utilisateur : son compte a un solde ou un historique de points. Archivez plutôt son compte.'; }
    if ($_GET['erreur'] === 'self_archive') { $erreur = 'Vous ne pouvez pas archiver votre propre compte.'; }
    if ($_GET['erreur'] === 'introuvable') { $erreur = 'Utilisateur introuvable.'; }
    if ($_GET['erreur'] === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }
    if ($_GET['erreur'] === 'self_statut') { $erreur = 'Vous ne pouvez pas désactiver votre propre compte.'; }
}

// Raccourci pour afficher du texte en securite
function e($texte)
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="users.css?v=<?= @filemtime(__DIR__ . '/users.css') ?>">
    <script src="users.js" defer></script>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <header class="topbar">
          <h2>Espace administrateur</h2>
          <nav>
            <a href="../../../index.php">Voir le site</a>
            <a href="../../logout.php">Déconnexion</a>
          </nav>
        </header>

        <main>
          <div class="bar">
            <div class="page-header"><h1>Utilisateurs</h1><p>Gérez les comptes de la plateforme.</p></div>
            <a class="button" href="add.php">+ Ajouter un utilisateur</a>
          </div>

          <?php if ($message !== '') { ?>
            <p class="alert success"><?= e($message) ?></p>
          <?php } ?>
          <?php if ($erreur !== '') { ?>
            <p class="alert error"><?= e($erreur) ?></p>
          <?php } ?>

          <form method="get" action="users.php" class="search-form" role="search">
            <label class="search-field"><span class="sr-only">Rechercher</span>
              <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par nom, prénom ou email...">
            </label>
            <select name="role" aria-label="Rôle">
              <option value="">Tous les rôles</option>
              <option value="admin" <?= $filtreRole === 'admin' ? 'selected' : '' ?>>Administrateur</option>
              <option value="agriculteur" <?= $filtreRole === 'agriculteur' ? 'selected' : '' ?>>Agriculteur</option>
            </select>
            <select name="statut" aria-label="Statut">
              <option value="">Tous les statuts</option>
              <option value="actif" <?= $filtreStatut === 'actif' ? 'selected' : '' ?>>Actif</option>
              <option value="inactif" <?= $filtreStatut === 'inactif' ? 'selected' : '' ?>>Inactif</option>
              <option value="archive" <?= $filtreStatut === 'archive' ? 'selected' : '' ?>>Archivé</option>
            </select>
            <?php if ($tri !== '') { ?>
              <input type="hidden" name="tri" value="<?= e($tri) ?>">
              <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
            <?php } ?>
            <button type="submit" class="button">Filtrer</button>
            <?php if ($recherche !== '' || $filtreRole !== '' || $filtreStatut !== '' || $tri !== '') { ?>
              <a href="users.php" class="reset">Réinitialiser</a>
            <?php } ?>
          </form>

          <p class="result-count"><?= count($users) ?> utilisateur<?= count($users) > 1 ? 's' : '' ?></p>
          <div class="table-wrap">
            <table class="users">
              <thead>
                <tr>
                  <th scope="col"><?= lienTri('nom', 'Nom') ?></th><th scope="col"><?= lienTri('prenom', 'Prénom') ?></th><th scope="col"><?= lienTri('email', 'Email') ?></th><th scope="col"><?= lienTri('role', 'Rôle') ?></th><th scope="col"><?= lienTri('statut', 'Statut') ?></th><th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
              </thead>
              <tbody>

              <?php foreach ($users as $u) { ?>
                <tr class="<?= $u['statut'] === 'inactif' ? 'is-inactif' : '' ?>">
                  <td class="cell-title" data-label="Nom"><strong><?= e($u['nom']) ?></strong></td>
                  <td data-label="Prénom"><?= e($u['prenom']) ?></td>
                  <td data-label="Email"><span class="cell-email"><?= e($u['email']) ?></span></td>
                  <td data-label="Rôle"><span class="tag <?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
                  <td data-label="Statut"><span class="tag <?= e($u['statut']) ?>"><?= (int) $u['archive'] === 1 ? 'archivé' : e($u['statut']) ?></span></td>
                  <td class="cell-actions">
                    <div class="actions">
                      <?php if ((int) $u['archive'] === 1) { ?>
                        <form method="post" action="archiver.php">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <input type="hidden" name="action" value="restaurer">
                          <button type="submit" class="edit">Restaurer</button>
                        </form>
                      <?php } else { ?>
                      <a class="edit" href="edit.php?id=<?= (int) $u['id_user'] ?>">Modifier</a>

                      <?php if ((int) $u['id_user'] !== (int) $_SESSION['id_user']) { ?>
                        <form method="post" action="statut.php">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <button type="submit" class="edit"><?= $u['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?></button>
                        </form>
                        <?php if ((int) $u['nb_contrats'] > 0 || (int) $u['a_des_points'] === 1) { // pas de suppression : archivage a la place ?>
                        <form method="post" action="archiver.php" data-confirm="Archiver le compte de <?= e($u['prenom'] . ' ' . $u['nom']) ?> ? Il ne pourra plus se connecter et ses annonces seront cachées. Ses contrats restent valides et vous pourrez le restaurer." data-confirm-label="Archiver">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <input type="hidden" name="action" value="archiver">
                          <button type="submit" class="delete">Archiver</button>
                        </form>
                        <?php } else { ?>
                        <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer l'utilisateur <?= e($u['prenom'] . ' ' . $u['nom']) ?> ? Cette action est définitive." data-confirm-label="Supprimer">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <button type="submit" class="delete">Supprimer</button>
                        </form>
                        <?php } ?>
                      <?php } ?>
                      <?php } ?>
                    </div>
                  </td>
                </tr>
              <?php } ?>
              <?php if (count($users) === 0) { ?>
                <tr><td colspan="6" class="empty">Aucun utilisateur trouvé.</td></tr>
              <?php } ?>
              </tbody>
            </table>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
