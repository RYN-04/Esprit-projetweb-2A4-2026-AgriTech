<?php
declare(strict_types=1);

require_once __DIR__ . '/../Views/admin/admin_materiel/includes/PdfExport.php';
require_once __DIR__ . '/../Views/materiel/includes/QrCode.php';

// Rapport de mission (A4 portrait, une page) : détails, météo, plan de la zone, QR code.
class RapportMissionPdf extends PdfExport
{
    private const VERT = [0.157, 0.212, 0.094];
    private const OLIVE = [0.376, 0.424, 0.22];
    private const GRIS = [0.373, 0.4, 0.314];
    private const FOND = [0.961, 0.953, 0.922];

    // $m = ligne de MissionDroneController::getDetail()
    public static function rapport(array $m): string
    {
        $numero = 'M-' . str_pad((string) $m['id_mission'], 5, '0', STR_PAD_LEFT);
        $s = self::rect(0, 750, 595, 92, self::OLIVE);
        $s .= self::text(48, 798, 'Rapport de mission drone', 19, true, [1, 1, 1]);
        $s .= self::text(48, 776, 'AgriTech — ' . $numero . ' — créé le ' . date('d/m/Y à H:i'), 10, false, [1, 1, 1]);

        $lignes = [
            ['Agriculteur', $m['prenom'] . ' ' . $m['nom']],
            ['Date', date('d/m/Y', strtotime($m['date_mission']))],
            ['Zone', $m['zone']],
            ['Type de mission', $m['type_mission']],
            ['Drone', $m['nom_drone'] . ' (' . $m['modele'] . ')'],
            ['Statut', $m['statut']],
            ['Surface', $m['surface_ha'] === null ? 'Non renseignée' : number_format((float) $m['surface_ha'], 2, ',', ' ') . ' ha'],
            ['Durée estimée', $m['duree_min'] === null ? 'Non renseignée' : $m['duree_min'] . ' min'],
            ['Avis météo', $m['meteo_avis'] ?? 'Non disponible'],
            ['Prévision', $m['meteo_resume'] ?? '—'],
            ['Plante surveillée', $m['nom_plante'] ?? '—'],
        ];
        $y = 720;
        foreach ($lignes as $i => [$label, $valeur]) {
            if ($i % 2 === 0) {
                $s .= self::rect(48, $y - 22, 499, 22, self::FOND);
            }
            $s .= self::text(60, $y - 15, $label, 10, false, self::GRIS);
            $s .= self::text(190, $y - 15, self::couper((string) $valeur, 345), 10, true, self::VERT);
            $y -= 22;
        }

        $points = $m['polygone'] === null ? null : ZoneGeo::lire($m['polygone']);
        $s .= self::text(48, 450, 'Plan de la zone', 12, true, self::VERT);
        $s .= self::rect(48, 240, 300, 196, self::FOND);
        $s .= $points === null
            ? self::text(60, 415, 'Zone non dessinée.', 10, false, self::GRIS)
            : self::plan($points, 58, 250, 280, 176);

        $code = (string) $m['code_qr'];
        $s .= self::qr(QrCode::encode('AgriTech ' . $numero . ' code ' . $code), 397, 286, 150);
        $s .= self::text(397, 270, 'Code de vérification', 9, false, self::GRIS);
        $s .= self::text(397, 252, $code, 12, true, self::VERT);
        $s .= self::text(48, 210, 'Vérifiez ce rapport dans AgriTech : Drones agricoles > Vérifier un rapport.', 9, false, self::GRIS);
        $s .= self::text(48, 196, 'La durée et l\'avis météo sont des estimations : ils ne remplacent pas le contrôle avant vol.', 9, false, self::GRIS);

        return self::assemble([$s], 595, 842, 'Rapport ' . $numero);
    }

    private static function couper(string $texte, float $largeur): string
    {
        while (mb_strlen($texte) > 1 && self::textWidth(self::encode($texte), 10, true) > $largeur) {
            $texte = mb_substr($texte, 0, -2) . '…';
        }
        return $texte;
    }

    // Contour de la zone, à l'échelle, nord en haut
    private static function plan(array $points, float $x, float $y, float $w, float $h): string
    {
        $k = cos(deg2rad(ZoneGeo::centre($points)[0]));
        $xs = array_map(fn ($p) => $p[1] * $k, $points);
        $ys = array_column($points, 0);
        $echelle = min($w / max(max($xs) - min($xs), 1e-9), $h / max(max($ys) - min($ys), 1e-9));
        $s = 'q 1.5 w 0.180 0.490 0.196 RG 0.800 0.900 0.780 rg ';
        foreach ($points as $i => $p) {
            $s .= sprintf('%.2F %.2F %s ', $x + ($xs[$i] - min($xs)) * $echelle, $y + ($ys[$i] - min($ys)) * $echelle, $i === 0 ? 'm' : 'l');
        }
        return $s . "h B Q\n";
    }

    private static function qr(QrCode $qr, float $x, float $y, float $cote): string
    {
        $module = $cote / ($qr->getTaille() + 2 * QrCode::MARGE);
        $s = self::rect($x, $y, $cote, $cote, [1, 1, 1]) . 'q 0 0 0 rg ';
        foreach ($qr->segments() as [$mx, $my, $n]) {
            $s .= sprintf('%.3F %.3F %.3F %.3F re ', $x + ($mx + QrCode::MARGE) * $module, $y + $cote - ($my + QrCode::MARGE + 1) * $module, $n * $module, $module);
        }
        return $s . "f Q\n";
    }
}
