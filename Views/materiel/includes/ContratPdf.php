<?php
declare(strict_types=1);

require_once __DIR__ . '/../../admin/admin_materiel/includes/PdfExport.php';
require_once __DIR__ . '/QrCode.php';

// Contrat PDF d'un achat ou d'une réservation confirmée (A4 portrait, une page), avec le QR code de vérification.
// Réutilise l'écriture PDF sans bibliothèque de PdfExport.
class ContratPdf extends PdfExport
{
    private const W = 595.0;
    private const H = 842.0;
    private const M = 48.0;
    private const VERT = [0.157, 0.212, 0.094];
    private const OLIVE = [0.376, 0.424, 0.22];
    private const GRIS = [0.373, 0.4, 0.314];
    private const TEXTE = [0.149, 0.196, 0.22];
    private const FOND = [0.961, 0.953, 0.922];

    // $c = ligne de CommandeMaterielController::getCommandeById(), $texteQr = contenu du QR code, $code = code lisible
    public static function contrat(array $c, string $numero, string $texteQr, string $code): string
    {
        $achat = $c['type_commande'] === 'achat';
        $largeur = self::W - 2 * self::M;
        $prix = fn ($v) => number_format((float) $v, 2, ',', ' ') . ' TND';
        $date = fn ($v) => date('d/m/Y', strtotime((string) $v));

        // bandeau
        $s = self::rect(0, self::H - 92, self::W, 92, self::OLIVE);
        $s .= self::text(self::M, self::H - 44, $achat ? 'Contrat de vente de matériel' : 'Contrat de réservation de matériel', 19, true, [1, 1, 1]);
        $s .= self::text(self::M, self::H - 66, 'AgriTech — ' . $numero . ' — ' . ($achat ? 'conclu le ' : 'demandé le ') . $date($c['date_commande']), 10, false, [1, 1, 1]);

        // vendeur et acheteur
        $y = self::H - 122;
        $col = ($largeur - 16) / 2;
        $parties = [
            ['Vendeur', $c['prenom_proprietaire'] . ' ' . $c['nom_proprietaire'], $c['email_proprietaire']],
            ['Acheteur', $c['prenom_acheteur'] . ' ' . $c['nom_acheteur'], $c['email_acheteur']],
        ];
        foreach ($parties as $i => [$role, $nom, $email]) {
            $x = self::M + $i * ($col + 16);
            $s .= self::rect($x, $y - 62, $col, 62, self::FOND);
            $s .= self::text($x + 12, $y - 17, $role, 8.5, true, self::OLIVE);
            $s .= self::text($x + 12, $y - 34, self::couper($nom, $col - 24, 12, true), 12, true, self::TEXTE);
            $s .= self::text($x + 12, $y - 50, self::couper($email, $col - 24, 9, false), 9, false, self::GRIS);
        }

        // objet du contrat
        $y -= 94;
        $s .= self::text(self::M, $y, 'Objet du contrat', 12, true, self::VERT);
        $y -= 12;
        $lignes = [
            ['Matériel', $c['nom_materiel']],
            ['Catégorie', $c['nom_categorie']],
            ['Quantité', (string) (int) $c['quantite']],
            ['Prix unitaire', $prix($c['prix_unitaire'])],
        ];
        if (!$achat) {
            $lignes[] = ['Réservé pour le', $date($c['date_reservation'])];
        }
        $lignes[] = ['Statut', CommandeMaterielController::STATUTS[$c['statut']]];
        foreach ($lignes as $n => [$label, $value]) {
            if ($n % 2 === 0) {
                $s .= self::rect(self::M, $y - 22, $largeur, 22, self::FOND);
            }
            $s .= self::text(self::M + 12, $y - 15, $label, 10, false, self::GRIS);
            $s .= self::text(self::M + 150, $y - 15, self::couper($value, $largeur - 162, 10, true), 10, true, self::TEXTE);
            $y -= 22;
        }
        $s .= self::rect(self::M, $y - 30, $largeur, 30, self::OLIVE);
        $s .= self::text(self::M + 12, $y - 20, 'Montant total', 12, true, [1, 1, 1]);
        $total = $prix($c['montant']);
        $s .= self::text(self::W - self::M - 12 - self::textWidth(self::encode($total), 13, true), $y - 20, $total, 13, true, [1, 1, 1]);

        // conditions : les règles réellement appliquées par la boutique (RM12, RM16, RM20)
        $y -= 58;
        $s .= self::text(self::M, $y, 'Conditions', 12, true, self::VERT);
        $conditions = $achat ? [
            'Le vendeur cède à l\'acheteur le matériel décrit ci-dessus, au prix indiqué.',
            'L\'achat est définitif : il ne peut pas être annulé depuis AgriTech.',
            'Le prix est celui de l\'annonce au moment de la commande'
                . ($c['paiement'] === 'paye' ? ', payé avec le solde AgriTech de l\'acheteur (1 point = 1 TND).' : '.'),
        ] : [
            'Le vendeur a accepté de réserver à l\'acheteur le matériel décrit ci-dessus, pour la date indiquée.',
            'L\'acheteur peut annuler la réservation dans AgriTech jusqu\'à cette date : le contrat n\'est alors plus valable.',
            'Le matériel est rendu au vendeur, qui l\'indique dans AgriTech : la réservation est alors terminée'
                . (in_array($c['paiement'], ['bloque', 'paye'], true) ? ' et le vendeur est payé.' : '.'),
        ];
        foreach ($conditions as $i => $condition) {
            $y -= 16;
            $s .= self::text(self::M, $y, ($i + 1) . '. ' . $condition, 9, false, self::TEXTE);
        }

        // signatures
        $y -= 26;
        foreach (['Signature du vendeur', 'Signature de l\'acheteur'] as $i => $label) {
            $x = self::M + $i * ($col + 16);
            $s .= self::text($x, $y, $label, 9, true, self::GRIS);
            $s .= self::line($x, $y - 54, $x + $col, $y - 54, self::GRIS);
        }

        // vérification
        $cote = 150.0;
        $bas = 62.0;
        $s .= self::rect(self::M, $bas, $largeur, $cote + 16, self::FOND);
        $s .= self::qr(QrCode::encode($texteQr), self::M + 8, $bas + 8, $cote);
        $x = self::M + $cote + 26;
        $s .= self::text($x, $bas + 136, 'Vérifier ce contrat', 12, true, self::VERT);
        foreach ([
            'Dans AgriTech : Matériel agricole > Vérifier un QR code.',
            'Scannez ce QR code, ou envoyez-en une photo.',
            'Le site indique si la transaction est réelle, annulée ou fausse,',
            'et affiche les informations officielles à comparer.',
        ] as $i => $ligne) {
            $s .= self::text($x, $bas + 116 - $i * 14, $ligne, 9, false, self::TEXTE);
        }
        $s .= self::text($x, $bas + 44, 'Code à saisir si le QR code est illisible', 8.5, false, self::GRIS);
        $s .= self::text($x, $bas + 26, $code, 13, true, self::VERT);

        $s .= self::text(self::M, 36, 'AgriTech — ' . $numero . ' — document créé le ' . date('d/m/Y à H:i'), 8, false, self::GRIS);

        return self::assemble([$s], self::W, self::H, 'Contrat ' . $numero);
    }

    // QR code vectoriel (net à toutes les tailles), avec sa zone blanche
    private static function qr(QrCode $qr, float $x, float $y, float $cote): string
    {
        $module = $cote / ($qr->getTaille() + 2 * QrCode::MARGE);
        $s = self::rect($x, $y, $cote, $cote, [1, 1, 1]) . 'q 0 0 0 rg ';
        foreach ($qr->segments() as [$mx, $my, $n]) {
            $s .= sprintf('%.3F %.3F %.3F %.3F re ', $x + ($mx + QrCode::MARGE) * $module, $y + $cote - ($my + QrCode::MARGE + 1) * $module, $n * $module, $module);
        }
        return $s . "f Q\n";
    }

    // Texte raccourci avec « … » s'il dépasse la largeur
    private static function couper(string $texte, float $largeur, float $taille, bool $gras): string
    {
        $largeur *= 0.93; // les largeurs des lettres accentuées sont approximatives
        if (self::textWidth(self::encode($texte), $taille, $gras) <= $largeur) {
            return $texte;
        }
        while ($texte !== '' && self::textWidth(self::encode($texte . '…'), $taille, $gras) > $largeur) {
            $texte = mb_substr($texte, 0, -1);
        }
        return rtrim($texte) . '…';
    }
}
