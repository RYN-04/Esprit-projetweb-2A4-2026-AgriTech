<?php
// PAGE : télécharge le QR code d'un matériel en image PNG (?id=<matériel>).
// Réservé à la personne qui a ajouté le matériel et à l'admin (RM22).

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/QrMaterielController.php';
require_once __DIR__ . '/includes/QrCode.php';

$materiel = (new MaterielController())->getMaterielById((int) matParam($_GET, 'id'));
if ($materiel === null) {
    header('Location: materiel.php?erreur=introuvable');
    exit;
}
if (!$isAdmin && (int) $materiel['id_user'] !== $me) {
    header('Location: ' . appBase() . '/Views/403.php');
    exit;
}

$texte = (new QrMaterielController())->texteMateriel($materiel);
if ($texte === null) {
    header('Location: qr.php?id=' . (int) $materiel['id_materiel']);
    exit;
}

$png = QrCode::encode($texte)->png();
header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="qr-materiel-' . (int) $materiel['id_materiel'] . '.png"');
header('Content-Length: ' . strlen($png));
header('Cache-Control: no-store');
echo $png;
exit;
