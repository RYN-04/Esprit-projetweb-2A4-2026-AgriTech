<?php
// PAGE : contrat PDF d'un achat ou d'une réservation confirmée (?id=<commande>), avec son QR code (RM23).
// Réservé à l'acheteur, au vendeur et à l'admin. Pas de contrat tant que la réservation n'est pas acceptée.

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/../../Controllers/QrMaterielController.php';
require_once __DIR__ . '/includes/ContratPdf.php';

$cc = new CommandeMaterielController();
$commande = $cc->getCommandeById((int) matParam($_GET, 'id'));

// Même réponse si la commande n'existe pas ou n'est pas la vôtre : on ne révèle rien
if ($commande === null || (!$isAdmin && !in_array($me, [(int) $commande['id_user'], (int) $commande['id_proprietaire']], true))) {
    header('Location: commandes.php?erreur=introuvable');
    exit;
}
$retour = 'commandes.php?' . ((int) $commande['id_proprietaire'] === $me ? 'vue=recues&' : '');
if (!$cc->aContrat($commande)) {
    header('Location: ' . $retour . 'erreur=contrat');
    exit;
}

$qc = new QrMaterielController();
$texte = $qc->texteContrat($commande);
$code = $qc->getCodeCommande((int) $commande['id_commande']);
if ($texte === null || $code === null) {
    header('Location: ' . $retour . 'erreur=qr');
    exit;
}

$numero = $qc->numeroContrat((int) $commande['id_commande']);
$pdf = ContratPdf::contrat($commande, $numero, $texte, $qc->formatCode($code));
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="contrat-' . $numero . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: no-store');
echo $pdf;
exit;
