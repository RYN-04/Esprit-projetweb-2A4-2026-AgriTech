<?php
// Onglets du module (Front Office). Variables attendues : $tab ('boutique' | 'annonces' | 'commandes' | 'notifications'),
// $isAdmin, $nbNotifs. L'admin ne voit que la boutique (il n'a ni annonces ni commandes).
$tabs = ['boutique' => ['materiel.php', 'store', 'Boutique']];
if (!$isAdmin) {
    $tabs['annonces'] = ['mes_materiels.php', 'box', 'Mes annonces'];
    $tabs['commandes'] = ['commandes.php', 'list', 'Mes commandes'];
    $tabs['notifications'] = ['notifications.php', 'bell', 'Notifications'];
}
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
