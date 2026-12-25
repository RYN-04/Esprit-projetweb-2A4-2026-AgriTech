<?php
// PAGE : acheter ou réserver un matériel de la boutique (agriculteur ou admin, jamais le sien).
// GET ?id=…&type=achat|reservation : formulaire. POST : validation PHP (RM10–RM14) puis commande en transaction (RM12, RM15).

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Commander du matériel - AgriTech';

$mc = new MaterielController();
$cc = new CommandeMaterielController();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$source = $isPost ? $_POST : $_GET;
$id = (int) matParam($source, 'id');

$materiel = $mc->getMaterielById($id);
if ($materiel === null || $materiel['statut_user'] !== 'actif' || (int) $materiel['archive'] === 1) {
    header('Location: materiel.php?erreur=introuvable');
    exit;
}
if ((int) $materiel['id_user'] === $me) {
    header('Location: materiel.php?erreur=propre');
    exit;
}

// Type proposé par défaut : celui demandé s'il est permis, sinon le seul possible
$type = matParam($source, 'type_commande') ?: matParam($source, 'type');
if (!in_array($type, ['achat', 'reservation'], true)) {
    $type = $mc->peutAcheter($materiel) ? 'achat' : 'reservation';
}
$values = ['type_commande' => $type, 'quantite' => '1', 'date_reservation' => ''];
$errors = [];
$errorCsrf = '';
$erreurStock = '';

if ($isPost) {
    foreach ($values as $name => $default) {
        $values[$name] = matParam($_POST, $name);
    }
    if (!csrfCheck()) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } else {
        $errors = $cc->validate($materiel, $me, $values);
        if (count($errors) === 0) {
            $commande = new CommandeMateriel(
                null,
                $id,
                $me, // RM6 : l'acheteur vient de la session
                $values['type_commande'],
                (int) $values['quantite'],
                0.0, // le prix est relu dans la base au moment de la commande
                $values['type_commande'] === 'reservation' ? $values['date_reservation'] : null,
                'en_cours'
            );
            $result = $cc->passerCommande($commande);
            if ($result === 'ok') {
                header('Location: commandes.php?ok=' . ($values['type_commande'] === 'achat' ? 'achat' : 'reservation'));
                exit;
            }
            // Quelqu'un a commandé entre-temps : on relit le stock et on explique
            $materiel = $mc->getMaterielById($id) ?? $materiel;
            $erreurStock = $result === 'stock'
                ? 'Le stock a changé entre-temps : il reste ' . (int) $materiel['quantite'] . ' unité(s). Ajustez la quantité.'
                : "Ce matériel n'est plus disponible.";
        }
    }
}

$disponible = $mc->estDisponible($materiel);
$typesPossibles = array_filter([
    'achat'       => $mc->peutAcheter($materiel),
    'reservation' => $mc->peutReserver($materiel),
]);
$stock = (int) $materiel['quantite'];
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

    <main class="container mat-main mat-edit">
      <a class="mat-back" href="materiel.php"><?= matIcon('back') ?>Retour à la boutique</a>
      <div class="mat-head"><div><p class="mat-eyebrow">Boutique de matériel</p><h1>Commander « <?= e($materiel['nom']) ?> »</h1></div></div>

      <div class="mat-order">
        <aside class="mat-card mat-order-summary" aria-label="Résumé de l'annonce">
          <div class="mat-product-top">
            <span class="mat-product-cat"><?= e($materiel['nom_categorie']) ?></span>
            <span class="mat-tag <?= matEtatClass($materiel['etat']) ?>"><?= e($materiel['etat']) ?></span>
          </div>
          <p class="mat-product-price"><?= e(matPrix($materiel['prix'])) ?><small>/ unité</small></p>
          <dl class="mat-dl">
            <dt>Vendeur</dt><dd><?= e($materiel['prenom_user'] . ' ' . $materiel['nom_user']) ?></dd>
            <dt>Stock</dt><dd><?= matStockBadge($materiel) ?></dd>
            <dt>Proposé à</dt><dd><span class="mat-mode <?= e($materiel['mode_offre']) ?>"><?= e(matModeLabel($materiel['mode_offre'])) ?></span></dd>
            <dt>Acquis le</dt><dd><?= e(date('d/m/Y', strtotime($materiel['date_acquisition']))) ?></dd>
          </dl>
          <?php $qrExportUrl = ''; require __DIR__ . '/includes/qr_card.php'; ?>
        </aside>

        <section class="mat-card">
          <?php if ($errorCsrf !== ''): ?><p class="alert error"><?= e($errorCsrf) ?></p><?php endif; ?>
          <?php if ($erreurStock !== ''): ?><p class="alert error"><?= e($erreurStock) ?></p><?php endif; ?>
          <?php if (isset($errors['_global'])): ?><p class="alert error"><?= e($errors['_global']) ?></p><?php endif; ?>

          <?php if (!$disponible): ?>
            <div class="mat-empty-state">
              <span class="mat-empty-icon"><?= matIcon('alert') ?></span>
              <p><?= $stock === 0 ? 'Rupture de stock : ce matériel ne peut plus être commandé pour le moment.' : 'Ce matériel est ' . e(mb_strtolower($materiel['etat'])) . ' : il ne peut pas être commandé.' ?></p>
              <a class="button outline" href="materiel.php">Retour à la boutique</a>
            </div>
          <?php else: ?>
            <form method="post" action="commander.php" novalidate data-materiel-form="commande" data-prix="<?= e((string) $materiel['prix']) ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">

              <fieldset class="mat-choice <?= matInvalid($errors, 'type_commande') ?>">
                <legend>Je veux</legend>
                <?php foreach (CommandeMaterielController::TYPES as $key => $label): ?>
                  <?php if (isset($typesPossibles[$key])): ?>
                    <label class="mat-radio">
                      <input type="radio" name="type_commande" value="<?= e($key) ?>" <?= $values['type_commande'] === $key ? 'checked' : '' ?>>
                      <span><?= matIcon($key === 'achat' ? 'cart' : 'calendar') ?><?= $key === 'achat' ? 'Acheter' : 'Réserver' ?></span>
                    </label>
                  <?php endif; ?>
                <?php endforeach; ?>
                <?= matError($errors, 'type_commande') ?>
              </fieldset>

              <label>Quantité <span class="mat-hint">(<?= $stock ?> disponible<?= $stock > 1 ? 's' : '' ?>)</span>
                <input type="number" name="quantite" min="1" max="<?= $stock ?>" step="1" value="<?= e($values['quantite']) ?>" class="<?= matInvalid($errors, 'quantite') ?>">
                <?= matError($errors, 'quantite') ?>
              </label>

              <label data-reservation-only>Date de réservation <span class="mat-hint">(dans les <?= CommandeMaterielController::RESERVATION_MAX_JOURS ?> prochains jours)</span>
                <input type="date" name="date_reservation" min="<?= date('Y-m-d') ?>" max="<?= e($cc->dateReservationMax()) ?>" value="<?= e($values['date_reservation']) ?>" class="<?= matInvalid($errors, 'date_reservation') ?>">
                <?= matError($errors, 'date_reservation') ?>
              </label>

              <p class="mat-total">Total : <strong data-total><?= e(matPrix((float) $materiel['prix'] * max(1, (int) $values['quantite']))) ?></strong></p>
              <p class="mat-hint">Le stock du vendeur diminue dès la validation. Une réservation peut être annulée jusqu'à sa date ; un achat est définitif.</p>

              <div class="mat-buttons">
                <button type="submit"><?= matIcon('check') ?>Confirmer</button>
                <a class="button outline" href="materiel.php">Annuler</a>
              </div>
            </form>
          <?php endif; ?>
        </section>
      </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
