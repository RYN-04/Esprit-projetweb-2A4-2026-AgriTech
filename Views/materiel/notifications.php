<?php
// PAGE : mes notifications de la boutique (agriculteur) — nouvelle commande, stock bas, rupture, annulation (RM15, RM16).
// Non lues en premier ; actions en POST + CSRF (notif_action.php).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Notifications - AgriTech';
$tab = 'notifications';

$nc = new NotificationMaterielController();
$type = matParam($_GET, 'type');
$notifications = $nc->listForUser($me, $type);
$nbLues = count(array_filter($notifications, fn ($n) => (int) $n['lu'] === 1));

$labels = [
    'commande'   => ['Commande', 'cart'],
    'stock_bas'  => ['Stock bas', 'alert'],
    'rupture'    => ['Rupture', 'alert'],
    'annulation' => ['Annulation', 'x'],
    'confirmation' => ['Réservation acceptée', 'check'],
    'refus'        => ['Réservation refusée', 'x'],
    'retour'       => ['Matériel rendu', 'back'],
    'energie'      => ['Énergie', 'bell'],
];

[$message, $erreur] = matFlash(
    ['lues' => 'Notifications marquées comme lues.', 'supprimees' => 'Notifications lues supprimées.'],
    ['csrf' => 'Requête invalide. Rechargez la page et réessayez.']
);
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="materiel.css?v=<?= @filemtime(__DIR__ . '/materiel.css') ?>">
    <script src="materiel.js?v=<?= @filemtime(__DIR__ . '/materiel.js') ?>" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container mat-main">
      <div class="mat-head">
        <div>
          <p class="mat-eyebrow">Boutique de matériel</p>
          <h1>Notifications</h1>
          <p>Commandes reçues, stock bas et ruptures de stock sur vos annonces.</p>
        </div>
        <div class="mat-head-actions">
          <?php if ($nbNotifs > 0): ?>
            <form method="post" action="notif_action.php">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="lire_tout">
              <button type="submit" class="button outline"><?= matIcon('check') ?>Tout marquer comme lu</button>
            </form>
          <?php endif; ?>
          <?php if ($nbLues > 0): ?>
            <form method="post" action="notif_action.php" data-confirm="Supprimer les <?= $nbLues ?> notification(s) déjà lue(s) ?" data-confirm-label="Supprimer">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="supprimer_lues">
              <button type="submit" class="button outline"><?= matIcon('trash') ?>Supprimer les lues</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>

      <nav class="mat-cats" aria-label="Type de notification">
        <a class="mat-cat <?= $type === '' ? 'active' : '' ?>" href="notifications.php">Toutes</a>
        <?php foreach ($labels as $key => [$label, $icon]): ?>
          <a class="mat-cat <?= $type === $key ? 'active' : '' ?>" href="?type=<?= e($key) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>

      <?php if (count($notifications) === 0): ?>
        <div class="mat-empty-state">
          <span class="mat-empty-icon"><?= matIcon('bell') ?></span>
          <p>Aucune notification pour le moment. Vous serez prévenu ici quand quelqu'un commande votre matériel ou quand votre stock devient bas.</p>
        </div>
      <?php else: ?>
        <ul class="mat-notifs">
          <?php foreach ($notifications as $n): ?>
            <?php [$label, $icon] = $labels[$n['type']] ?? ['Info', 'bell']; ?>
            <li class="mat-notif <?= e($n['type']) ?> <?= (int) $n['lu'] === 0 ? 'is-unread' : '' ?>">
              <span class="mat-notif-icon"><?= matIcon($icon) ?></span>
              <div class="mat-notif-body">
                <p><strong><?= e($label) ?></strong> · <?= e($n['message']) ?></p>
                <small>
                  <?= e(date('d/m/Y à H:i', strtotime($n['date_notif']))) ?>
                  <?php if ($n['id_materiel'] !== null && $n['nom_materiel'] !== null): ?>
                    · <a href="edit.php?id=<?= (int) $n['id_materiel'] ?>">Modifier l'annonce</a>
                  <?php endif; ?>
                </small>
              </div>
              <?php if ((int) $n['lu'] === 0): ?>
                <form method="post" action="notif_action.php">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="lire">
                  <input type="hidden" name="id" value="<?= (int) $n['id_notification'] ?>">
                  <button type="submit" class="mat-notif-read" title="Marquer comme lue"><?= matIcon('check') ?><span class="mat-sr">Marquer comme lue</span></button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
