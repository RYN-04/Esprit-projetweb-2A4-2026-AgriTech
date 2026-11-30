<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../../Controllers/DashboardController.php';
require_once __DIR__ . '/../../Controllers/DemandeFermetureController.php';

// Seul l'admin a le droit d'etre ici (sinon : login ou page 403)
requireRole('admin');

$pageTitle = 'Tableau de bord - AgriTech';
$currentPage = 'dashboard';

// Vrais chiffres lus dans la base
$dashboard = new DashboardController();
$stats = $dashboard->getStats();
$energieTotals = $dashboard->getEnergieTotals();

// Notifications : demandes de fermeture de compte en attente
try {
    $demandes = (new DemandeFermetureController())->listPending();
} catch (PDOException $e) {
    error_log('AgriTech - demandes de fermeture : ' . $e->getMessage()); // table absente : migration pas encore faite
    $demandes = [];
}

function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <div class="admin-wrap">
      <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

      <div class="admin-main">
        <header class="topbar">
          <h2>Espace administrateur</h2>
          <nav>
            <a href="../../index.php">Voir le site</a>
            <a href="../logout.php">Déconnexion</a>
          </nav>
        </header>

        <main>
          <div class="page-header"><h1>Tableau de bord</h1><p>Vue d'ensemble de votre exploitation.</p></div>
          <?php if (($_GET['ok'] ?? '') === 'demande_traitee'): ?>
            <p class="alert success">Demande marquée comme traitée.</p>
          <?php endif; ?>

          <?php if (count($demandes) > 0): ?>
            <section class="notif-panel" aria-label="Notifications">
              <h2>Demandes de fermeture de compte <span class="notif-count"><?= count($demandes) ?></span></h2>
              <?php foreach ($demandes as $d): ?>
                <article class="notif-item">
                  <?php if (!empty($d['photo'])): ?>
                    <img class="notif-avatar" src="../uploads/avatars/<?= e(basename($d['photo'])) ?>" alt="" width="44" height="44">
                  <?php else: ?>
                    <span class="notif-avatar initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($d['prenom'], 0, 1))) ?></span>
                  <?php endif; ?>
                  <div class="notif-body">
                    <strong><?= e($d['prenom'] . ' ' . $d['nom']) ?></strong>
                    <small><?= e($d['email']) ?> · <?= e(date('d/m/Y H:i', strtotime($d['date_demande']))) ?></small>
                    <p><?= e($d['description']) ?></p>
                  </div>
                  <div class="notif-actions">
                    <a class="secondary" href="admin_users/users.php?q=<?= urlencode($d['email']) ?>">Voir l'utilisateur</a>
                    <form method="post" action="demande_traitee.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $d['id_demande'] ?>">
                      <button type="submit">Marquer traitée</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            </section>
          <?php endif; ?>

          <div class="stats">
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.2.6 3.5 2.4 3.5 6"/></svg></span><div><h2>Utilisateurs</h2><strong><?= (int) $stats['users'] ?></strong><p><?= (int) $stats['admins'] ?> admin(s) · <?= (int) $stats['agriculteurs'] ?> agriculteur(s)</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/></svg></span><div><h2>Comptes actifs</h2><strong><?= (int) $stats['actifs'] ?></strong><p><?= (int) $stats['inactifs'] ?> compte(s) inactif(s)</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="5" r="2.5"/><circle cx="19" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M7 7l2 2M17 7l-2 2M7 17l2-2M17 17l-2-2"/></svg></span><div><h2>Drones</h2><strong><?= (int) $stats['drones'] ?></strong><p>Nombre de drones</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="7" cy="17" r="3.5"/><circle cx="18" cy="18" r="2.5"/><path d="M10.5 17H15.5M7 13.5V8h6l3 5h3.5v3.5M13 8V5h3"/></svg></span><div><h2>Matériel</h2><strong><?= (int) $stats['materiel'] ?></strong><p>Équipements agricoles</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></span><div><h2>Énergie</h2><strong><?= (int) $stats['energies'] ?></strong><p>Sources d'énergie enregistrées</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/></svg></span><div><h2>Énergie totale</h2><strong><?= number_format($energieTotals['production'], 2, ',', ' ') ?> kWh</strong><p>produits · <?= number_format($energieTotals['consommation'], 2, ',', ' ') ?> kWh consommés (<?= (int) $stats['production'] + (int) $stats['consommation'] ?> opérations)</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/><path d="M8.5 11h7M8.5 14h4"/></svg></span><div><h2>Publications</h2><strong><?= (int) $stats['publications'] ?></strong><p>Publications du forum</p></div></article>
            <article class="stat-card"><span class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22V10M12 10C12 6 9 3 4 3c0 5 3 7 8 7ZM12 14c0-4 3-7 8-7 0 5-3 7-8 7Z"/></svg></span><div><h2>Plantes</h2><strong><?= (int) $stats['plantes'] ?></strong><p>Plantes suivies</p></div></article>
          </div>
        </main>

        <?php require_once __DIR__ . '/../includes/footer.php'; ?>
      </div>
    </div>
  </body>
</html>
