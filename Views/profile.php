<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/../Controllers/UserController.php';
require_once __DIR__ . '/../Controllers/DemandeFermetureController.php';

// Page réservée aux utilisateurs connectés
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Mon profil - AgriTech';
$currentPage = 'profile';

$userController = new UserController();
$demandeController = new DemandeFermetureController();
$id = (int) $_SESSION['id_user'];
$user = $userController->getUserById($id);

// Jeton CSRF simple (à remplacer par le helper de la tâche B1 quand il sera prêt)
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$errorsProfile = [];
$errorsPwd = [];
$errorPhoto = '';
$errorFace = '';
$errorFermeture = '';
$oldDescription = '';
$errorCsrf = '';
$old = ['nom' => $user['nom'], 'prenom' => $user['prenom'], 'email' => $user['email']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errorCsrf = 'Requête invalide. Rechargez la page et réessayez.';
    } elseif (($_POST['action'] ?? '') === 'profil') {
        // ---- D1 : modifier le profil ----
        $old['nom'] = trim($_POST['nom'] ?? '');
        $old['prenom'] = trim($_POST['prenom'] ?? '');
        $old['email'] = trim($_POST['email'] ?? '');

        // Validation PHP (mêmes règles que validation.js)
        foreach (['nom' => 'Le nom', 'prenom' => 'Le prénom'] as $field => $label) {
            $value = $old[$field];
            if ($value === '') {
                $errorsProfile[$field] = $label . ' est obligatoire.';
            } elseif (mb_strlen($value) < 2 || mb_strlen($value) > 100) {
                $errorsProfile[$field] = $label . ' doit contenir entre 2 et 100 caractères.';
            } elseif (!preg_match("/^[\p{L} '\-]+$/u", $value)) {
                $errorsProfile[$field] = $label . ' ne doit contenir que des lettres.';
            }
        }

        if ($old['email'] === '') {
            $errorsProfile['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
            $errorsProfile['email'] = 'Adresse email invalide.';
        } elseif ($userController->emailExists($old['email'], $id)) {
            $errorsProfile['email'] = 'Cet email est déjà utilisé.';
        }

        if (empty($errorsProfile)) {
            // Le rôle et le statut ne changent pas ici : on garde ceux de la base
            $updated = new User($id, $old['nom'], $old['prenom'], $old['email'], '', $user['role'], $user['statut']);
            $userController->updateUser($updated, $id);
            header('Location: profile.php?ok=profil');
            exit;
        }
    } elseif (($_POST['action'] ?? '') === 'photo') {
        // ---- Photo de profil : envoyer / remplacer ----
        $errorPhoto = $userController->changePhoto($id, $_FILES['photo'] ?? []);
        if ($errorPhoto === '') {
            header('Location: profile.php?ok=photo');
            exit;
        }
    } elseif (($_POST['action'] ?? '') === 'face') {
        // ---- Face ID : enregistrer / remplacer son visage ----
        $faceDescriptor = $userController->parseFaceDescriptor((string) ($_POST['face_descriptor'] ?? ''));
        if ($faceDescriptor === null) {
            $errorFace = 'Visage invalide. Réessayez.';
        } elseif ($userController->faceExists($faceDescriptor, $id)) {
            $errorFace = 'Ce visage est déjà associé à un autre compte.';
        } else {
            $userController->setFaceDescriptor($id, $faceDescriptor);
            header('Location: profile.php?ok=face');
            exit;
        }
    } elseif (($_POST['action'] ?? '') === 'photo_delete') {
        // ---- Photo de profil : retirer ----
        $userController->removePhoto($id);
        header('Location: profile.php?ok=photo_supprimee');
        exit;
    } elseif (($_POST['action'] ?? '') === 'fermeture') {
        // ---- Demande de fermeture de compte (notification pour l'admin) ----
        $oldDescription = trim($_POST['description'] ?? '');
        $errorFermeture = $demandeController->validateDescription($oldDescription);
        if ($errorFermeture === '' && $demandeController->hasPending($id)) {
            $errorFermeture = 'Vous avez déjà une demande en cours de traitement.';
        }
        if ($errorFermeture === '') {
            $demandeController->addDemande(new DemandeFermeture(null, $id, $oldDescription));
            header('Location: profile.php?ok=demande');
            exit;
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        // ---- D2 : changer le mot de passe ----
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $new2 = $_POST['new_password2'] ?? '';

        if ($current === '') {
            $errorsPwd['current_password'] = 'Le mot de passe actuel est obligatoire.';
        } elseif (!password_verify($current, $user['password'])) {
            $errorsPwd['current_password'] = 'Mot de passe actuel incorrect.';
        }

        if ($new === '') {
            $errorsPwd['new_password'] = 'Le nouveau mot de passe est obligatoire.';
        } elseif (strlen($new) < 8) {
            $errorsPwd['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }

        if ($new2 !== $new) {
            $errorsPwd['new_password2'] = 'Les mots de passe ne correspondent pas.';
        }

        if (empty($errorsPwd)) {
            $userController->updatePassword($id, $new);
            session_regenerate_id(true);
            header('Location: profile.php?ok=mdp');
            exit;
        }
    }
}

$demandeEnCours = $demandeController->hasPending($id);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <script src="assets/js/validation.js" defer></script>
    <script src="assets/js/face.js" defer></script>
  </head>
  <body>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="small">
      <section class="auth-card">
        <h1>Mon profil</h1>
        <p class="lead">Modifiez vos informations personnelles.</p>

        <?php if (($_GET['ok'] ?? '') === 'profil'): ?>
          <p class="alert success">Profil mis à jour.</p>
        <?php elseif (($_GET['ok'] ?? '') === 'mdp'): ?>
          <p class="alert success">Mot de passe modifié.</p>
        <?php elseif (($_GET['ok'] ?? '') === 'photo'): ?>
          <p class="alert success">Photo de profil mise à jour.</p>
        <?php elseif (($_GET['ok'] ?? '') === 'face'): ?>
          <p class="alert success">Face ID enregistré. Vous pouvez maintenant vous connecter avec votre visage.</p>
        <?php elseif (($_GET['ok'] ?? '') === 'photo_supprimee'): ?>
          <p class="alert success">Photo de profil supprimée.</p>
        <?php elseif (($_GET['ok'] ?? '') === 'demande'): ?>
          <p class="alert success">Votre demande de fermeture de compte a été envoyée à l'administrateur.</p>
        <?php endif; ?>
        <?php if ($errorCsrf !== ''): ?>
          <p class="alert error"><?= e($errorCsrf) ?></p>
        <?php endif; ?>

        <div class="avatar-row">
          <?php if (!empty($user['photo'])): ?>
            <img class="avatar-lg" src="uploads/avatars/<?= e(basename($user['photo'])) ?>" alt="Ma photo de profil" width="96" height="96">
          <?php else: ?>
            <span class="avatar-lg avatar-initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['prenom'], 0, 1))) ?></span>
          <?php endif; ?>
          <div>
            <form method="post" action="profile.php" enctype="multipart/form-data" novalidate data-validate class="avatar-form">
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="action" value="photo">
              <label>Photo de profil (JPG, PNG ou WebP, 2 Mo max)
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-required data-accept="image/jpeg,image/png,image/webp" data-maxsize="2097152" data-label="La photo" class="<?= $errorPhoto !== '' ? 'invalid' : '' ?>">
                <?php if ($errorPhoto !== ''): ?><span class="field-error"><?= e($errorPhoto) ?></span><?php endif; ?>
              </label>
              <div class="avatar-actions">
                <button type="submit">Enregistrer la photo</button>
              </div>
            </form>
            <?php if (!empty($user['photo'])): ?>
              <form method="post" action="profile.php" class="avatar-actions" data-confirm="Voulez-vous vraiment retirer votre photo de profil ?" data-confirm-label="Retirer">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="photo_delete">
                <button type="submit" class="btn-small btn-small-danger">Retirer la photo</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <form method="post" action="profile.php" novalidate data-validate>
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="profil">
          <label>Nom
            <input type="text" name="nom" value="<?= e($old['nom']) ?>" data-required data-min="2" data-max="100" data-letters data-label="Le nom" class="<?= isset($errorsProfile['nom']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsProfile['nom'])): ?><span class="field-error"><?= e($errorsProfile['nom']) ?></span><?php endif; ?>
          </label>
          <label>Prénom
            <input type="text" name="prenom" value="<?= e($old['prenom']) ?>" data-required data-min="2" data-max="100" data-letters data-label="Le prénom" class="<?= isset($errorsProfile['prenom']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsProfile['prenom'])): ?><span class="field-error"><?= e($errorsProfile['prenom']) ?></span><?php endif; ?>
          </label>
          <label>Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" data-required data-email data-max="190" data-label="L'email" class="<?= isset($errorsProfile['email']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsProfile['email'])): ?><span class="field-error"><?= e($errorsProfile['email']) ?></span><?php endif; ?>
          </label>
          <button type="submit">Enregistrer</button>
        </form>
      </section>

      <section class="auth-card" style="margin-top:24px">
        <h1>Mot de passe</h1>
        <p class="lead">Choisissez un nouveau mot de passe.</p>

        <form method="post" action="profile.php" novalidate data-validate>
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="password">
          <label>Mot de passe actuel
            <input type="password" name="current_password" data-required data-label="Le mot de passe actuel" class="<?= isset($errorsPwd['current_password']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsPwd['current_password'])): ?><span class="field-error"><?= e($errorsPwd['current_password']) ?></span><?php endif; ?>
          </label>
          <label>Nouveau mot de passe
            <input type="password" name="new_password" data-required data-min="8" data-label="Le nouveau mot de passe" class="<?= isset($errorsPwd['new_password']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsPwd['new_password'])): ?><span class="field-error"><?= e($errorsPwd['new_password']) ?></span><?php endif; ?>
          </label>
          <label>Confirmer le nouveau mot de passe
            <input type="password" name="new_password2" data-required data-match="new_password" data-label="La confirmation" class="<?= isset($errorsPwd['new_password2']) ? 'invalid' : '' ?>">
            <?php if (isset($errorsPwd['new_password2'])): ?><span class="field-error"><?= e($errorsPwd['new_password2']) ?></span><?php endif; ?>
          </label>
          <button type="submit">Changer le mot de passe</button>
        </form>
      </section>

      <section class="auth-card" style="margin-top:24px">
        <h1>Face ID</h1>
        <p class="lead"><?= !empty($user['face_descriptor']) ? 'Face ID activé : vous pouvez vous connecter avec votre visage.' : "Face ID non activé : enregistrez votre visage pour vous connecter sans mot de passe." ?></p>
        <form method="post" action="profile.php" novalidate>
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="action" value="face">
          <input type="hidden" id="face_descriptor" name="face_descriptor" value="">
          <button type="button" class="face-btn" data-face-capture data-submit data-target="#face_descriptor" data-status="#face-status" data-title="Enregistrer mon visage"><?= !empty($user['face_descriptor']) ? 'Remplacer mon visage' : 'Enregistrer mon visage' ?></button>
          <p class="face-status<?= $errorFace !== '' ? ' error' : '' ?>" id="face-status" role="status" aria-live="polite"><?= e($errorFace) ?></p>
        </form>
      </section>

      <section class="close-account">
        <?php if ($demandeEnCours): ?>
          <p class="hint">Votre demande de fermeture de compte est en cours de traitement par l'administrateur.</p>
        <?php else: ?>
          <details <?= $errorFermeture !== '' ? 'open' : '' ?>>
            <summary class="button btn-small btn-small-danger">Fermer mon compte</summary>
            <form method="post" action="profile.php" novalidate data-validate>
              <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
              <input type="hidden" name="action" value="fermeture">
              <label>Pourquoi souhaitez-vous fermer votre compte ?
                <textarea name="description" data-required data-min="10" data-max="500" data-label="La description" class="<?= $errorFermeture !== '' ? 'invalid' : '' ?>"><?= e($oldDescription) ?></textarea>
                <?php if ($errorFermeture !== ''): ?><span class="field-error"><?= e($errorFermeture) ?></span><?php endif; ?>
              </label>
              <p class="hint">Votre demande sera envoyée à l'administrateur, qui fermera votre compte.</p>
              <button type="submit" class="btn-small btn-small-danger">Envoyer la demande</button>
            </form>
          </details>
        <?php endif; ?>
      </section>
    </main>
    <?php require_once __DIR__ . '/includes/footer.php'; ?>
  </body>
</html>
