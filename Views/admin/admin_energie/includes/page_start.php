<?php
// Début commun du HTML des pages admin Énergie (head + sidebar + topbar). À inclure après <body>.
// Ferme avec includes/page_end.php. Variable attendue : $pageClass ('' ou 'en-form-page')
?>
<div class="admin-wrap">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>
  <div class="admin-main">
    <?php require __DIR__ . '/topbar.php'; ?>
    <main class="<?= e($pageClass) ?>">
