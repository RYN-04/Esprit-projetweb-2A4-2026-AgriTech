<?php
// PAGE : actions sur mes notifications (POST + CSRF uniquement, puis redirection) :
// lire (une), lire_tout, supprimer_lues. Le destinataire est toujours dans la requête SQL.

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: notifications.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: notifications.php?erreur=csrf');
    exit;
}

$nc = new NotificationMaterielController();
$action = matParam($_POST, 'action');
$ok = '';
if ($action === 'lire') {
    $nc->markRead((int) matParam($_POST, 'id'), $me);
} elseif ($action === 'lire_tout') {
    $nc->markAllRead($me);
    $ok = 'lues';
} elseif ($action === 'supprimer_lues') {
    $nc->deleteRead($me);
    $ok = 'supprimees';
}
// Retour sur la page d'origine (cloche de la navbar) : seulement un chemin interne au site, sinon la page des notifications
$retour = matParam($_POST, 'retour');
if ($retour !== '' && str_starts_with($retour, appBase() . '/') && !str_contains($retour, '..') && preg_match('#^/[A-Za-z0-9/_.\-]*(\?[A-Za-z0-9=&_.%\-]*)?$#', $retour)) {
    header('Location: ' . $retour);
    exit;
}
header('Location: notifications.php' . ($ok !== '' ? '?ok=' . $ok : ''));
exit;
