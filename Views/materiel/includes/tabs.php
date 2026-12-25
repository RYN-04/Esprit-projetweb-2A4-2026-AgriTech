<?php
// Onglets du module (Front Office). Variables attendues : $tab ('boutique' | 'annonces' | 'commandes' | 'solde' | 'verifier' | 'notifications'),
// $nbNotifs. Mêmes onglets pour un agriculteur et un admin.
$tabs = [
    'boutique'      => ['materiel.php', 'store', 'Boutique'],
    'annonces'      => ['mes_materiels.php', 'box', 'Mes annonces'],
    'commandes'     => ['commandes.php', 'list', 'Mes commandes'],
    'solde'         => ['solde.php', 'wallet', 'Mon solde'],
    'verifier'      => ['verifier.php', 'shield', 'Vérifier un QR code'],
    'notifications' => ['notifications.php', 'bell', 'Notifications'],
];
?>
<nav class="mat-tabs mat-tabs-front" aria-label="Boutique de matériel">
  <?php foreach ($tabs as $key => [$href, $icon, $label]): ?>
    <a href="<?= $href ?>" class="<?= $tab === $key ? 'active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
      <?= matIcon($icon) ?><span><?= e($label) ?></span>
      <?php if ($key === 'notifications' && $nbNotifs > 0): ?>
        <b class="mat-badge" aria-label="<?= $nbNotifs ?> non lue(s)"><?= $nbNotifs ?></b>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
