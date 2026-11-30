<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/../Controllers/UserController.php';

// Déjà connecté : pas besoin de voir la page de connexion
if (isset($_SESSION['id_user'])) {
    header('Location: ' . homeUrlForRole($_SESSION['role'] ?? ''));
    exit;
}

$pageTitle = 'Connexion - AgriTech';
$currentPage = 'login';

// Message affiché si la session a expiré (voir session.php)
$timeout = !empty($_SESSION['timeout']);
unset($_SESSION['timeout']);

// Protection contre les essais répétés : 5 erreurs => blocage de 5 minutes
const MAX_TENTATIVES = 5;
const DUREE_BLOCAGE = 300;

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrfCheck()) {
        $errors['login'] = 'Requête invalide. Rechargez la page et réessayez.';
    } elseif (($_SESSION['login_bloque_jusqua'] ?? 0) > time()) {
        $minutes = (int) ceil(($_SESSION['login_bloque_jusqua'] - time()) / 60);
        $errors['login'] = 'Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).';
    } else {
        // Server-side validation (same rules as validation.js)
        if ($email === '') {
            $errors['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide.';
        }
        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }

        if (empty($errors)) {
            $userController = new UserController();
            $user = $userController->getUserByEmail($email);

            // Same message for "unknown email" and "wrong password" (don't reveal which one)
            if ($user === null || !password_verify($password, $user['password'])) {
                $errors['login'] = 'Email ou mot de passe incorrect.';
                $_SESSION['login_echecs'] = ($_SESSION['login_echecs'] ?? 0) + 1;
                if ($_SESSION['login_echecs'] >= MAX_TENTATIVES) {
                    $_SESSION['login_bloque_jusqua'] = time() + DUREE_BLOCAGE;
                    $_SESSION['login_echecs'] = 0;
                }
            } elseif ($user['statut'] !== 'actif') {
                $errors['login'] = 'Votre compte est désactivé. Contactez un administrateur.';
            } else {
                loginUser($user); // helper de security.php (partagé avec login_face.php)

                header('Location: ' . homeUrlForRole($user['role']));
                exit;
            }
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <script src="assets/js/face.js" defer></script>
    <script src="assets/js/validation.js" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="small">
      <div class="auth-bg" aria-hidden="true">
        <svg width="0" height="0" style="position:absolute"><symbol id="leaf" viewBox="0 0 24 24"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"/></symbol></svg>
        <svg class="leaf gold" style="left:8%;animation-delay:0s;animation-duration:14s" viewBox="0 0 24 24" aria-hidden="true"><use href="#leaf"/></svg>
        <svg class="leaf green" style="left:30%;animation-delay:-5s;animation-duration:16s" viewBox="0 0 24 24" aria-hidden="true"><use href="#leaf"/></svg>
        <svg class="leaf gold" style="left:62%;animation-delay:-9s;animation-duration:13s" viewBox="0 0 24 24" aria-hidden="true"><use href="#leaf"/></svg>
        <svg class="leaf green" style="left:84%;animation-delay:-3s;animation-duration:15s" viewBox="0 0 24 24" aria-hidden="true"><use href="#leaf"/></svg>
      </div>
      <section class="auth-card">
        <h1>Connexion</h1>
        <p class="lead">Accédez à votre espace AgriTech.</p>
        <?php if (isset($_GET['inscrit'])): ?>
          <p class="alert success">Compte créé. Vous pouvez maintenant vous connecter.</p>
        <?php endif; ?>
        <?php if (isset($_GET['deconnecte'])): ?>
          <p class="alert success">Vous êtes déconnecté.</p>
        <?php endif; ?>
        <?php if ($timeout): ?>
          <p class="alert error">Session expirée après 30 minutes d'inactivité. Reconnectez-vous.</p>
        <?php endif; ?>
        <?php if (isset($errors['login'])): ?>
          <p class="alert error"><?= e($errors['login']) ?></p>
        <?php endif; ?>
        <form method="post" action="login.php" novalidate data-validate>
          <?= csrfField() ?>
          <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" data-required data-email data-label="L'email" class="<?= isset($errors['email']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
          </label>
          <label>Mot de passe
            <input type="password" name="password" data-required data-label="Le mot de passe" class="<?= isset($errors['password']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
          </label>
          <button type="submit">Se connecter</button>
        </form>
        <div class="face-or"><span>ou</span></div>
        <button type="button" class="face-btn" id="face-login-btn" data-csrf="<?= e(csrfToken()) ?>" data-url="login_face.php">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2M9 10v1M15 10v1M12 10v4h-1M9 16c1.5 1.2 4.5 1.2 6 0"/></svg>
          Se connecter avec Face ID
        </button>
        <p class="face-status" id="face-login-status" role="status" aria-live="polite"></p>
        <p class="alt">Pas de compte ? <a href="register.php">Inscription</a></p>
      </section>
    </main>
    <?php require_once __DIR__ . '/includes/footer.php'; ?>
  </body>
</html>
