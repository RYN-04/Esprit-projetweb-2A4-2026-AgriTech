<?php // <head> commun : styles admin + tableau/formulaires de admin_users + validation JS ?>
<?php require __DIR__ . '/../../includes/head.php'; ?>
<link rel="stylesheet" href="../admin_users/users.css?v=<?= @filemtime(__DIR__ . '/../../admin_users/users.css') ?>">
<link rel="stylesheet" href="drones.css?v=<?= @filemtime(__DIR__ . '/../drones.css') ?>">
<link rel="stylesheet" href="../../drones/drones.css?v=<?= @filemtime(__DIR__ . '/../../../drones/drones.css') ?>">
<script src="../../assets/js/validation.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/validation.js') ?>" defer></script>
<script src="drones.js?v=<?= @filemtime(__DIR__ . '/../drones.js') ?>" defer></script>
