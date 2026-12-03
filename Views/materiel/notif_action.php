<?php
// PAGE : actions sur mes notifications (POST + CSRF uniquement, puis redirection) :
// lire (une), lire_tout, supprimer_lues. Le destinataire est toujours dans la requête SQL.

require_once __DIR__ . '/includes/init.php';
matRequireFarmer($isAdmin);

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
header('Location: notifications.php' . ($ok !== '' ? '?ok=' . $ok : ''));
exit;
