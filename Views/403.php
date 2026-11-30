<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

http_response_code(403);
$pageTitle = 'Accès refusé - AgriTech';
$currentPage = '';
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
  </head>
  <body>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="small">
      <section class="auth-card">
        <h1>Accès refusé</h1>
        <p class="lead">Vous n'avez pas le droit d'ouvrir cette page.</p>
        <p class="alt"><a href="<?= htmlspecialchars(homeUrlForRole($_SESSION['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">Retour à l'accueil</a></p>
      </section>
    </main>
    <?php require_once __DIR__ . '/includes/footer.php'; ?>
  </body>
</html>
