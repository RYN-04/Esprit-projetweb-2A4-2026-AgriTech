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
    if ($_GET['ok'] === 'desactive') { $message = 'Compte désactivé.'; }
}
$erreur = '';
if (isset($_GET['erreur'])) {
    if ($_GET['erreur'] === 'self')        { $erreur = 'Vous ne pouvez pas supprimer votre propre compte.'; }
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
    <link rel="stylesheet" href="users.css">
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

          <form method="get" action="users.php" class="search-form">
            <input type="text" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par nom, prénom ou email...">
            <select name="role">
              <option value="">Tous les rôles</option>
              <option value="admin" <?= $filtreRole === 'admin' ? 'selected' : '' ?>>Administrateur</option>
              <option value="agriculteur" <?= $filtreRole === 'agriculteur' ? 'selected' : '' ?>>Agriculteur</option>
            </select>
            <select name="statut">
              <option value="">Tous les statuts</option>
              <option value="actif" <?= $filtreStatut === 'actif' ? 'selected' : '' ?>>Actif</option>
              <option value="inactif" <?= $filtreStatut === 'inactif' ? 'selected' : '' ?>>Inactif</option>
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

          <div class="table-wrap">
            <table class="users">
              <tr>
                <th><?= lienTri('nom', 'Nom') ?></th><th><?= lienTri('prenom', 'Prénom') ?></th><th><?= lienTri('email', 'Email') ?></th><th><?= lienTri('role', 'Rôle') ?></th><th><?= lienTri('statut', 'Statut') ?></th><th>Actions</th>
              </tr>

              <?php foreach ($users as $u) { ?>
                <tr>
                  <td><?= e($u['nom']) ?></td>
                  <td><?= e($u['prenom']) ?></td>
                  <td><?= e($u['email']) ?></td>
                  <td><span class="tag <?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
                  <td><span class="tag <?= e($u['statut']) ?>"><?= e($u['statut']) ?></span></td>
                  <td>
                    <div class="actions">
                      <a class="edit" href="edit.php?id=<?= (int) $u['id_user'] ?>">Modifier</a>

                      <?php if ((int) $u['id_user'] !== (int) $_SESSION['id_user']) { ?>
                        <form method="post" action="statut.php">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <button type="submit" class="edit"><?= $u['statut'] === 'actif' ? 'Désactiver' : 'Activer' ?></button>
                        </form>
                        <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer l'utilisateur <?= e($u['prenom'] . ' ' . $u['nom']) ?> ? Cette action est définitive." data-confirm-label="Supprimer">
                          <?= csrfField() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id_user'] ?>">
                          <button type="submit" class="delete">Supprimer</button>
                        </form>
                      <?php } ?>
                    </div>
                  </td>
                </tr>
              <?php } ?>
              <?php if (count($users) === 0) { ?>
                <tr><td colspan="6">Aucun utilisateur trouvé.</td></tr>
              <?php } ?>
            </table>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
