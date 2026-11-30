<?php
// Cache les erreurs techniques au visiteur : il voit un message simple,
// le détail réel va dans le journal PHP (xampp/php/logs/php_error_log).
// Pour voir les erreurs à l'écran pendant le développement : APP_DEBUG = true.
const APP_DEBUG = false;
const MESSAGE_ERREUR = "Un problème est survenu de notre côté. Veuillez réessayer dans quelques instants.";

if (!APP_DEBUG) {
    ini_set('display_errors', '0');
    ob_start(); // la page à moitié construite sera jetée si une erreur arrive

    set_exception_handler(function ($e) {
        error_log('AgriTech - ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
        afficherErreur();
    });

    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            error_log('AgriTech - ' . $err['message'] . ' (' . $err['file'] . ':' . $err['line'] . ')');
            afficherErreur();
        }
    });
}

function afficherErreur()
{
    while (ob_get_level() > 0) { ob_end_clean(); }
    http_response_code(500);

    // login_face.php attend du JSON
    if (defined('ERREUR_JSON')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => MESSAGE_ERREUR, 'redirect' => '']);
        return;
    }

    $accueil = function_exists('appBase') ? appBase() . '/index.php' : '/';
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Oups - AgriTech</title>
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; background: #FAFAF5; color: #263238; font-family: system-ui, Arial, sans-serif; }
    .carte { max-width: 440px; text-align: center; background: #fff; border-top: 4px solid #D4A017; border-radius: 16px; padding: 36px 28px; box-shadow: 0 12px 32px rgba(27, 67, 50, .1); }
    h1 { margin: 0 0 10px; font-size: 1.4rem; color: #1B4332; }
    p { margin: 0 0 22px; color: #5d6d66; }
    a { display: inline-block; padding: 10px 22px; border-radius: 999px; background: #D4A017; color: #1B4332; font-weight: 700; text-decoration: none; }
  </style>
</head>
<body>
  <div class="carte">
    <h1>Oups, quelque chose s'est mal passé</h1>
    <p><?= htmlspecialchars(MESSAGE_ERREUR, ENT_QUOTES, 'UTF-8') ?></p>
    <a href="<?= htmlspecialchars($accueil, ENT_QUOTES, 'UTF-8') ?>">Retour à l'accueil</a>
  </div>
</body>
</html>
<?php
}
