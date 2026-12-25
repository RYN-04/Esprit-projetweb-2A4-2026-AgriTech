<?php
// PAGE : archive ou restaure une de mes annonces (le propriétaire est vérifié par le Controller, RM6)
// (POST + CSRF uniquement, puis redirection). Les commandes et les contrats sont gardés (RM26).

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: mes_materiels.php');
    exit;
}
if (!csrfCheck()) {
    header('Location: mes_materiels.php?erreur=csrf');
    exit;
}

$archiver = matParam($_POST, 'action') !== 'restaurer';
$result = (new MaterielController())->archiverMateriel((int) matParam($_POST, 'id'), $archiver, $me);
$ok = in_array($result, ['archive', 'restaure'], true);
header('Location: mes_materiels.php?' . ($ok ? 'ok=' : ($result === 'doublon' ? 'archive=1&' : '') . 'erreur=') . $result);
exit;
