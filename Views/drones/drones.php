<?php
// PAGE : mes missions de drones (agriculteur) — liste (JOIN Drone) + ajout. Chacun ne voit que ses missions.

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Mes missions de drones - AgriTech';

$controller = new MissionDroneController();
$drones = (new DroneController())->listDrones();
$values = missionValeurs();
$errors = [];
$erreurCsrf = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = missionSaisie($values);
    if (!csrfCheck()) {
        $erreurCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $controller->enregistrer(missionObjet(null, $me, $values), null, false);
        if (count($errors) === 0) {
            header('Location: drones.php?ok=ajoutee');
            exit;
        }
    }
}
$statuts = MissionDroneController::statutsAgriculteur(null);
$missionId = 0;
$onglet = 'missions';

$missions = $controller->listMissions('', '', 0, $me);

$message = '';
$ok = $_GET['ok'] ?? '';
if ($ok === 'ajoutee')   { $message = 'Mission ajoutée.'; }
if ($ok === 'modifiee')  { $message = 'Mission modifiée.'; }
if ($ok === 'supprimee') { $message = 'Mission supprimée.'; }
if ($ok === 'traitement') { $message = 'Traitement planifié créé : retrouvez-le dans « Plantes et traitements ».'; }
$erreur = '';
$err = $_GET['erreur'] ?? '';
if ($err === 'introuvable') { $erreur = 'Mission introuvable.'; }
if ($err === 'traitement')  { $erreur = 'Cette mission ne permet pas de créer un traitement.'; }
if ($err === 'csrf')        { $erreur = 'Requête invalide. Rechargez la page et réessayez.'; }
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container drone-main">
      <h1>Mes missions de drones</h1>
      <p>Planifiez et suivez les missions de drones sur vos parcelles.</p>

      <?php if ($message !== '') { ?><p class="alert success"><?= e($message) ?></p><?php } ?>
      <?php if ($erreur !== '') { ?><p class="alert error"><?= e($erreur) ?></p><?php } ?>
      <?php if ($erreurCsrf !== '') { ?><p class="alert error"><?= e($erreurCsrf) ?></p><?php } ?>

      <?php require __DIR__ . '/includes/onglets.php'; ?>

      <div class="drone-grid large">
        <section class="drone-card">
          <h2>Nouvelle mission</h2>
          <form method="post" action="drones.php" novalidate data-validate>
            <?= csrfField() ?>
            <?php require __DIR__ . '/includes/form.php'; ?>
            <div class="drone-buttons"><button type="submit">Ajouter</button></div>
          </form>
        </section>

        <section class="drone-card">
          <h2><?= count($missions) ?> mission<?= count($missions) > 1 ? 's' : '' ?></h2>
          <table class="drone-table">
            <thead><tr><th>Date</th><th>Zone</th><th>Drone</th><th>Météo</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($missions as $m) { ?>
              <tr>
                <td><strong><?= e(date('d/m/Y', strtotime($m['date_mission']))) ?></strong></td>
                <td><?= e($m['zone']) ?><small><?= e($m['type_mission']) ?><?= $m['surface_ha'] !== null ? ' · ' . (float) $m['surface_ha'] . ' ha · ' . (int) $m['duree_min'] . ' min' : '' ?></small></td>
                <td><?= e($m['nom_drone']) ?></td>
                <td><span class="meteo <?= missionClasseMeteo($m['meteo_avis']) ?>"><?= e($m['meteo_avis'] ?? '—') ?></span></td>
                <td><span class="drone-tag <?= e(str_replace(' ', '-', $m['statut'])) ?>"><?= e($m['statut']) ?></span></td>
                <td>
                  <div class="drone-actions">
                    <a class="edit" href="edit.php?id=<?= (int) $m['id_mission'] ?>">Modifier</a>
                    <a class="edit" href="rapport.php?id=<?= (int) $m['id_mission'] ?>">PDF</a>
                    <?php if ($m['statut'] === 'Terminée' && $m['id_plante'] !== null && $m['id_traitement'] === null) { ?>
                      <a class="edit" href="probleme.php?id=<?= (int) $m['id_mission'] ?>">Signaler un problème</a>
                    <?php } elseif ($m['id_traitement'] !== null) { ?><small>Traitement créé</small><?php } ?>
                    <form method="post" action="delete.php" data-confirm="Voulez-vous vraiment supprimer cette mission ?" data-confirm-label="Supprimer">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $m['id_mission'] ?>">
                      <button type="submit" class="delete">Supprimer</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php } ?>
            <?php if (count($missions) === 0) { ?>
              <tr><td colspan="6" class="drone-empty">Aucune mission pour le moment.</td></tr>
            <?php } ?>
            </tbody>
          </table>
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
