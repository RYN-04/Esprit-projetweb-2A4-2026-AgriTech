<?php
// PAGE : liste des drones (recherche + filtre par état), avec le nombre de missions (JOIN)

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Drones - AgriTech';
$tab = 'drones';

$recherche = trim($_GET['q'] ?? '');
$filtreEtat = $_GET['etat'] ?? '';
$filtreUsage = $_GET['usage'] ?? '';
$controller = new DroneController();
$drones = $controller->listDrones($recherche, $filtreEtat, $filtreUsage);
$compteurs = $controller->compteurs();

$message = '';
$ok = $_GET['ok'] ?? '';
if ($ok === 'ajoute')   { $message = 'Drone ajouté.'; }
if ($ok === 'modifie')  { $message = 'Drone modifié.'; }
if ($ok === 'supprime') { $message = 'Drone supprimé.'; }
if ($ok === 'revise')   { $message = 'Révision enregistrée.'; }
$erreur = '';
$err = $_GET['erreur'] ?? '';
if ($err === 'utilise')     { $erreur = 'Impossible de supprimer ce drone : des missions l\'utilisent encore.'; }
if ($err === 'photo')       { $erreur = 'La photo n\'a pas pu être enregistrée. Vérifiez les droits du dossier Views/uploads.'; }
if ($err === 'introuvable') { $erreur = 'Drone introuvable.'; }
if ($err === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

      <div class="admin-main">
        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main>
          <div class="bar">
            <div class="page-header"><h1>Drones</h1><p>Gérez la flotte de drones agricoles.</p></div>
            <a class="button" href="add.php">+ Ajouter un drone</a>
          </div>

          <?php if ($message !== '') { ?><p class="alert success"><?= e($message) ?></p><?php } ?>
          <?php if ($erreur !== '') { ?><p class="alert error"><?= e($erreur) ?></p><?php } ?>

          <?php foreach ($drones as $d) { if ((int) $d['vols'] >= (int) $d['seuil_revision']) { ?>
            <p class="alert error"><?= e($d['nom_drone']) ?> : révision nécessaire (<?= (int) $d['vols'] ?> missions depuis la dernière).</p>
          <?php } } ?>

          <?php require __DIR__ . '/../../drones/includes/compteurs.php'; ?>

          <form method="get" action="drones.php" class="search-form" role="search">
            <label class="search-field"><span class="sr-only">Rechercher</span>
              <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par nom ou modèle...">
            </label>
            <select name="etat" aria-label="État">
              <option value="">Tous les états</option>
              <?php foreach (DroneController::ETATS as $etat) { ?>
                <option value="<?= e($etat) ?>" <?= $filtreEtat === $etat ? 'selected' : '' ?>><?= e($etat) ?></option>
              <?php } ?>
            </select>
            <select name="usage" aria-label="Type d'usage">
              <option value="">Tous les usages</option>
              <?php foreach (DroneController::TYPES_USAGE as $u) { ?>
                <option value="<?= e($u) ?>" <?= $filtreUsage === $u ? 'selected' : '' ?>><?= e($u) ?></option>
              <?php } ?>
            </select>
            <button type="submit" class="button">Filtrer</button>
            <?php if ($recherche !== '' || $filtreEtat !== '' || $filtreUsage !== '') { ?><a href="drones.php" class="reset">Réinitialiser</a><?php } ?>
          </form>

          <p class="result-count"><?= count($drones) ?> drone<?= count($drones) > 1 ? 's' : '' ?></p>
          <div class="table-wrap">
            <table class="users">
              <thead>
                <tr><th scope="col">Nom</th><th scope="col">Modèle</th><th scope="col">État</th><th scope="col">Missions</th><th scope="col">Capacités</th><th scope="col">Révision</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
              </thead>
              <tbody>
              <?php foreach ($drones as $d) { ?>
                <tr>
                  <td class="cell-title" data-label="Nom"><?php if ($d['photo'] !== null) { ?><img class="miniature" src="../../uploads/drones/<?= e($d['photo']) ?>" alt=""><?php } ?><strong><?= e($d['nom_drone']) ?></strong>
                    <?php require __DIR__ . '/../../drones/includes/description.php'; ?></td>
                  <td data-label="Modèle"><?= e($d['modele']) ?><br><small><?= e($d['type_usage']) ?></small></td>
                  <td data-label="État"><span class="tag <?= e(str_replace(' ', '-', $d['etat'])) ?>"><?= e($d['etat']) ?></span></td>
                  <td data-label="Missions"><a href="missions.php?id_drone=<?= (int) $d['id_drone'] ?>"><?= (int) $d['nb_missions'] ?></a></td>
                  <td data-label="Capacités"><?= e(str_replace(',', ', ', $d['types_mission'])) ?><br><small>max <?= (float) $d['surface_max_ha'] ?> ha</small></td>
                  <td data-label="Révision"><?= (int) $d['vols'] ?> / <?= (int) $d['seuil_revision'] ?></td>
                  <td class="cell-actions">
                    <div class="actions">
                      <a class="edit" href="edit.php?id=<?= (int) $d['id_drone'] ?>">Modifier</a>
                      <form method="post" action="revision.php" data-confirm="Confirmer la révision de <?= e($d['nom_drone']) ?> ?" data-confirm-label="Confirmer">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $d['id_drone'] ?>">
                        <button type="submit" class="edit">Réviser</button>
                      </form>
                      <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer le drone <?= e($d['nom_drone']) ?> ?" data-confirm-label="Supprimer">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $d['id_drone'] ?>">
                        <button type="submit" class="delete" <?= (int) $d['nb_missions'] > 0 ? 'disabled title="Ce drone a des missions"' : '' ?>>Supprimer</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php } ?>
              <?php if (count($drones) === 0) { ?>
                <tr><td colspan="7" class="empty">Aucun drone trouvé.</td></tr>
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
