<?php
// PAGE : mon solde en points (RM27–RM31) — recharge par carte (Stripe), points bloqués, historique.
// Les paiements dont la page de retour ne s'est jamais ouverte sont vérifiés auprès de Stripe à chaque visite.

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/StripeController.php';

$pageTitle = 'Mon solde - AgriTech';
$tab = 'solde';

$sc = new SoldeController();
$stripe = new StripeController();
$creditees = $sc->verifierEnAttente($me, $stripe);
$enAttente = $sc->countEnAttente($me);
$solde = $sc->getSolde($me) ?? 0.0;
$bloque = $sc->getBloque($me);
$type = matParam($_GET, 'type');
$mouvements = $sc->listMouvements($me, ['type' => $type]);

// ?euros=… : montant proposé depuis la page de commande (solde insuffisant)
$euros = $sc->parseEuros(matParam($_GET, 'euros')) ?? 50;

[$message, $erreur] = matFlash(
    [
        'recharge' => 'Paiement confirmé : vos points ont été ajoutés à votre solde.',
        'attente'  => 'Votre paiement est en cours de confirmation. Vos points seront ajoutés dès que Stripe l\'aura validé : rechargez cette page dans un instant.',
    ],
    [
        'montant'     => 'Le montant doit être un nombre entier entre ' . SoldeController::EURO_MIN . ' et ' . SoldeController::EURO_MAX . ' €.',
        'annulee'     => 'Recharge annulée : aucun montant n\'a été débité.',
        'stripe'      => 'Le paiement par carte est indisponible pour le moment. Aucun montant n\'a été débité. Réessayez plus tard.',
        'introuvable' => 'Recharge introuvable.',
        'csrf'        => 'Requête invalide. Rechargez la page et réessayez.',
    ]
);
if ($creditees > 0 && $message === '') {
    $message = 'Paiement confirmé : vos points ont été ajoutés à votre solde.';
    $erreur = '';
}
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
          <h1>Mon solde</h1>
          <p>Rechargez vos points par carte, puis utilisez-les pour acheter et réserver du matériel. 1 point = 1 TND.</p>
        </div>
      </div>
      <?php require __DIR__ . '/includes/tabs.php'; ?>

      <?php if ($message !== ''): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><p class="alert error"><?= e($erreur) ?></p><?php endif; ?>
      <?php if ($enAttente > 0): ?>
        <p class="mat-banner info"><?= matIcon('alert') ?><span><?= $enAttente ?> recharge<?= $enAttente > 1 ? 's' : '' ?> non terminée<?= $enAttente > 1 ? 's' : '' ?> : si vous avez payé, vos points arriveront ici automatiquement.</span></p>
      <?php endif; ?>

      <div class="mat-stats mat-stats-2">
        <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('wallet') ?></span><div><span>Solde disponible</span><strong><?= e(matPoints($solde)) ?></strong></div></div>
        <div class="mat-stat"><span class="mat-stat-icon"><?= matIcon('calendar') ?></span><div><span>Bloqués par vos réservations</span><strong><?= e(matPoints($bloque)) ?></strong></div></div>
      </div>

      <section class="mat-card" id="recharger">
        <h2>Recharger mon solde</h2>
        <?php if (!$stripe->estConfigure()): ?>
          <p class="mat-muted">Le paiement par carte n'est pas encore configuré sur ce serveur.<?= $isAdmin ? ' Mettez une clé de test dans le fichier stripe.php (voir docs/stripe.md).' : '' ?></p>
        <?php else: ?>
          <form method="post" action="recharge.php" novalidate data-materiel-form="recharge" data-taux="<?= SoldeController::POINTS_PAR_EURO ?>" data-min="<?= SoldeController::EURO_MIN ?>" data-max="<?= SoldeController::EURO_MAX ?>">
            <?= csrfField() ?>
            <div class="mat-presets" role="group" aria-label="Montants rapides">
              <?php foreach ([20, 50, 100, 500] as $preset): ?>
                <button type="button" class="mat-preset" data-euros="<?= $preset ?>"><?= $preset ?> €</button>
              <?php endforeach; ?>
            </div>
            <label>Montant en euros <span class="mat-hint">(de <?= SoldeController::EURO_MIN ?> à <?= number_format(SoldeController::EURO_MAX, 0, ',', ' ') ?> €, sans centimes)</span>
              <input type="number" name="euros" min="<?= SoldeController::EURO_MIN ?>" max="<?= SoldeController::EURO_MAX ?>" step="1" value="<?= $euros ?>">
            </label>
            <p class="mat-total">Vous recevez : <strong data-points><?= e(matPoints($euros * SoldeController::POINTS_PAR_EURO)) ?></strong></p>
            <p class="mat-hint">1 € = <?= SoldeController::POINTS_PAR_EURO ?> points. Le paiement se fait sur la page sécurisée de Stripe : AgriTech ne voit jamais votre numéro de carte. Les points ne sont pas convertibles en argent.</p>
            <div class="mat-buttons"><button type="submit"><?= matIcon('card') ?>Payer avec Stripe</button></div>
          </form>
        <?php endif; ?>
      </section>

      <h2 class="mat-subtitle" id="historique">Historique</h2>
      <nav class="mat-cats" aria-label="Filtrer l'historique">
        <a class="mat-cat <?= isset(SoldeController::TYPES[$type]) ? '' : 'active' ?>" href="solde.php#historique">Tout</a>
        <?php foreach (SoldeController::TYPES as $key => $label): ?>
          <a class="mat-cat <?= $type === $key ? 'active' : '' ?>" href="?type=<?= e($key) ?>#historique"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php $avecUtilisateur = false; require __DIR__ . '/includes/mouvements.php'; ?>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
  </body>
</html>
