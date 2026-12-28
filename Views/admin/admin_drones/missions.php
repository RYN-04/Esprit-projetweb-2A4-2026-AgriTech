<?php
// PAGE : liste des missions de drones (JOIN User + Drone), recherche et filtres

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Missions de drones - AgriTech';
$tab = 'missions';

$recherche = trim($_GET['q'] ?? '');
$filtreStatut = $_GET['statut'] ?? '';
$filtreDrone = (int) ($_GET['id_drone'] ?? 0);
$missions = (new MissionDroneController())->listMissions($recherche, $filtreStatut, $filtreDrone);
$drones = (new DroneController())->listDrones();

$message = '';
$ok = $_GET['ok'] ?? '';
if ($ok === 'ajoutee')   { $message = 'Mission ajoutée.'; }
if ($ok === 'modifiee')  { $message = 'Mission modifiée.'; }
if ($ok === 'supprimee') { $message = 'Mission supprimée.'; }
$erreur = '';
$err = $_GET['erreur'] ?? '';
if ($err === 'introuvable') { $erreur = 'Mission introuvable.'; }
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
            <div class="page-header"><h1>Missions</h1><p>Missions de drones planifiées pour les agriculteurs.</p></div>
            <a class="button" href="mission_add.php">+ Ajouter une mission</a>
          </div>

          <?php if ($message !== '') { ?><p class="alert success"><?= e($message) ?></p><?php } ?>
          <?php if ($erreur !== '') { ?><p class="alert error"><?= e($erreur) ?></p><?php } ?>

          <form method="get" action="missions.php" class="search-form" role="search">
            <label class="search-field"><span class="sr-only">Rechercher</span>
              <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher par zone, drone ou agriculteur...">
            </label>
            <select name="id_drone" aria-label="Drone">
              <option value="0">Tous les drones</option>
              <?php foreach ($drones as $d) { ?>
                <option value="<?= (int) $d['id_drone'] ?>" <?= $filtreDrone === (int) $d['id_drone'] ? 'selected' : '' ?>><?= e($d['nom_drone']) ?></option>
              <?php } ?>
            </select>
            <select name="statut" aria-label="Statut">
              <option value="">Tous les statuts</option>
              <?php foreach (MissionDroneController::STATUTS as $s) { ?>
                <option value="<?= e($s) ?>" <?= $filtreStatut === $s ? 'selected' : '' ?>><?= e($s) ?></option>
              <?php } ?>
            </select>
            <button type="submit" class="button">Filtrer</button>
            <?php if ($recherche !== '' || $filtreStatut !== '' || $filtreDrone > 0) { ?><a href="missions.php" class="reset">Réinitialiser</a><?php } ?>
          </form>

          <p class="result-count"><?= count($missions) ?> mission<?= count($missions) > 1 ? 's' : '' ?></p>
          <div class="table-wrap">
            <table class="users">
              <thead>
                <tr><th scope="col">Date</th><th scope="col">Zone</th><th scope="col">Drone</th><th scope="col">Agriculteur</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
              </thead>
              <tbody>
              <?php foreach ($missions as $m) { ?>
                <tr>
                  <td class="cell-title" data-label="Date"><strong><?= e(date('d/m/Y', strtotime($m['date_mission']))) ?></strong></td>
                  <td data-label="Zone"><?= e($m['zone']) ?><br><small><?= e($m['type_mission']) ?><?= $m['surface_ha'] !== null ? ' · ' . (float) $m['surface_ha'] . ' ha · ' . (int) $m['duree_min'] . ' min' : '' ?></small><?php if ($m['meteo_avis'] !== null) { ?> <span class="meteo <?= missionClasseMeteo($m['meteo_avis']) ?>"><?= e($m['meteo_avis']) ?></span><?php } ?></td>
                  <td data-label="Drone"><?= e($m['nom_drone']) ?></td>
                  <td data-label="Agriculteur"><?= e($m['prenom'] . ' ' . $m['nom']) ?></td>
                  <td data-label="Statut"><span class="tag <?= e(str_replace(' ', '-', $m['statut'])) ?>"><?= e($m['statut']) ?></span></td>
                  <td class="cell-actions">
                    <div class="actions">
                      <a class="edit" href="mission_edit.php?id=<?= (int) $m['id_mission'] ?>">Modifier</a>
                      <a class="edit" href="../../drones/rapport.php?id=<?= (int) $m['id_mission'] ?>">PDF</a>
                      <form method="post" action="mission_delete.php" data-confirm="Voulez-vous vraiment supprimer cette mission ?" data-confirm-label="Supprimer">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $m['id_mission'] ?>">
                        <button type="submit" class="delete">Supprimer</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php } ?>
              <?php if (count($missions) === 0) { ?>
                <tr><td colspan="6" class="empty">Aucune mission trouvée.</td></tr>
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
