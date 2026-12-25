<?php
declare(strict_types=1);

// Générateur de QR code sans bibliothèque (norme ISO/IEC 18004) : texte UTF-8 en mode octets,
// correction d'erreur M (≈ 15 % du code peut être abîmé), versions 1 à 40, choix du meilleur masque.
// Algorithme d'après « QR Code generator » de Project Nayuki (licence MIT).
//
//   $qr = QrCode::encode('texte');  $qr->svg();  $qr->png();  $qr->getModules();
class QrCode
{
    public const MARGE = 4; // zone blanche obligatoire autour du code, en modules

    // Correction M : octets de correction par bloc et nombre de blocs, pour chaque version (index 0 inutilisé)
    private const ECC_PAR_BLOC = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26,
        26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    private const NB_BLOCS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16,
        17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];

    private int $version;
    private int $taille;
    private array $modules = [];  // [y][x] => true = noir
    private array $reserves = []; // [y][x] => true = motif fixe (jamais masqué)

    public static function encode(string $texte): self
    {
        for ($v = 1; $v <= 40; $v++) {
            $capacite = self::nbOctetsDonnees($v) * 8;
            if (4 + ($v < 10 ? 8 : 16) + strlen($texte) * 8 <= $capacite) {
                return new self($v, $texte);
            }
        }
        throw new LengthException('Texte trop long pour un QR code.');
    }

    private function __construct(int $version, string $texte)
    {
        $this->version = $version;
        $this->taille = $version * 4 + 17;
        $this->modules = $this->reserves = array_fill(0, $this->taille, array_fill(0, $this->taille, false));
        $this->dessinerMotifs();
        $this->placerDonnees($this->ajouterCorrection($this->donnees($texte)));

        $meilleur = 0;
        $min = PHP_INT_MAX;
        for ($masque = 0; $masque < 8; $masque++) {
            $this->appliquerMasque($masque);
            $this->dessinerFormat($masque);
            $score = $this->penalite();
            if ($score < $min) {
                $min = $score;
                $meilleur = $masque;
            }
            $this->appliquerMasque($masque); // XOR : appliqué deux fois = annulé
        }
        $this->appliquerMasque($meilleur);
        $this->dessinerFormat($meilleur);
    }

    public function getModules(): array
    {
        return $this->modules;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    // ------------------------------------------------------------------ images

    public function svg(string $label = 'QR code'): string
    {
        $d = '';
        foreach ($this->segments() as [$x, $y, $n]) {
            $d .= 'M' . ($x + self::MARGE) . ' ' . ($y + self::MARGE) . 'h' . $n . 'v1h-' . $n . 'z';
        }
        $c = $this->taille + 2 * self::MARGE;
        return '<svg class="mat-qr" viewBox="0 0 ' . $c . ' ' . $c . '" role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
             . '" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h' . $c . 'v' . $c . 'H0z"/><path fill="#000" d="' . $d . '"/></svg>';
    }

    // PNG noir et blanc (1 bit par pixel), écrit à la main : l'extension GD n'est pas activée par défaut dans XAMPP
    public function png(int $echelle = 12): string
    {
        $cote = ($this->taille + 2 * self::MARGE) * $echelle;
        $blanche = "\0" . str_repeat("\xFF", (int) ceil($cote / 8));
        $image = str_repeat($blanche, self::MARGE * $echelle);
        foreach ($this->modules as $ligne) {
            $bits = str_repeat('1', self::MARGE * $echelle);
            foreach ($ligne as $noir) {
                $bits .= str_repeat($noir ? '0' : '1', $echelle);
            }
            $bits = str_pad($bits, (int) ceil($cote / 8) * 8, '1');
            $octets = "\0" . implode('', array_map(fn ($o) => chr((int) bindec($o)), str_split($bits, 8)));
            $image .= str_repeat($octets, $echelle);
        }
        $image .= str_repeat($blanche, self::MARGE * $echelle);

        $bloc = fn (string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        return "\x89PNG\r\n\x1a\n"
             . $bloc('IHDR', pack('NNCCCCC', $cote, $cote, 1, 0, 0, 0, 0))
             . $bloc('IDAT', gzcompress($image, 9))
             . $bloc('IEND', '');
    }

    // Suites horizontales de modules noirs : [x, y, longueur]
    public function segments(): array
    {
        $segments = [];
        foreach ($this->modules as $y => $ligne) {
            for ($x = 0; $x < $this->taille; $x++) {
                if ($ligne[$x]) {
                    $debut = $x;
                    while ($x + 1 < $this->taille && $ligne[$x + 1]) {
                        $x++;
                    }
                    $segments[] = [$debut, $y, $x - $debut + 1];
                }
            }
        }
        return $segments;
    }

    // ------------------------------------------------------------------ données et correction d'erreur

    // Modules disponibles pour les données + la correction (hors motifs fixes)
    private static function nbModulesDonnees(int $v): int
    {
        $n = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $a = intdiv($v, 7) + 2;
            $n -= (25 * $a - 10) * $a - 55;
            if ($v >= 7) {
                $n -= 36;
            }
        }
        return $n;
    }

    private static function nbOctetsDonnees(int $v): int
    {
        return intdiv(self::nbModulesDonnees($v), 8) - self::ECC_PAR_BLOC[$v] * self::NB_BLOCS[$v];
    }

    private function donnees(string $texte): array
    {
        $capacite = self::nbOctetsDonnees($this->version);
        $bits = '0100' . str_pad(decbin(strlen($texte)), $this->version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($texte) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, $capacite * 8 - strlen($bits)));
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0');
        $octets = array_map('bindec', str_split($bits, 8));
        for ($bourrage = 0xEC; count($octets) < $capacite; $bourrage ^= 0xEC ^ 0x11) {
            $octets[] = $bourrage;
        }
        return $octets;
    }

    // Découpe en blocs, ajoute la correction Reed-Solomon et entrelace
    private function ajouterCorrection(array $donnees): array
    {
        $nbBlocs = self::NB_BLOCS[$this->version];
        $ecc = self::ECC_PAR_BLOC[$this->version];
        $total = intdiv(self::nbModulesDonnees($this->version), 8);
        $nbCourts = $nbBlocs - $total % $nbBlocs;
        $longCourt = intdiv($total, $nbBlocs) - $ecc;

        $diviseur = self::diviseurRs($ecc);
        $blocs = [];
        $corrections = [];
        for ($i = 0, $k = 0; $i < $nbBlocs; $i++) {
            $n = $longCourt + ($i < $nbCourts ? 0 : 1);
            $blocs[$i] = array_slice($donnees, $k, $n);
            $k += $n;
            $corrections[$i] = self::resteRs($blocs[$i], $diviseur);
        }
        $resultat = [];
        for ($i = 0; $i <= $longCourt; $i++) {
            foreach ($blocs as $bloc) {
                if (isset($bloc[$i])) {
                    $resultat[] = $bloc[$i];
                }
            }
        }
        for ($i = 0; $i < $ecc; $i++) {
            foreach ($corrections as $c) {
                $resultat[] = $c[$i];
            }
        }
        return $resultat;
    }

    // Multiplication dans GF(2^8) modulo 0x11D
    private static function multiplier(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private static function diviseurRs(int $degre): array
    {
        $r = array_fill(0, $degre, 0);
        $r[$degre - 1] = 1;
        $racine = 1;
        for ($i = 0; $i < $degre; $i++) {
            for ($j = 0; $j < $degre; $j++) {
                $r[$j] = self::multiplier($r[$j], $racine) ^ ($r[$j + 1] ?? 0);
            }
            $racine = self::multiplier($racine, 2);
        }
        return $r;
    }

    private static function resteRs(array $donnees, array $diviseur): array
    {
        $reste = array_fill(0, count($diviseur), 0);
        foreach ($donnees as $octet) {
            $facteur = $octet ^ array_shift($reste);
            $reste[] = 0;
            foreach ($diviseur as $i => $coef) {
                $reste[$i] ^= self::multiplier($coef, $facteur);
            }
        }
        return $reste;
    }

    // ------------------------------------------------------------------ dessin du code

    private function fixer(int $x, int $y, bool $noir): void
    {
        $this->modules[$y][$x] = $noir;
        $this->reserves[$y][$x] = true;
    }

    private function dessinerMotifs(): void
    {
        $t = $this->taille;
        for ($i = 0; $i < $t; $i++) { // lignes de synchronisation
            $this->fixer(6, $i, $i % 2 === 0);
            $this->fixer($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$t - 4, 3], [3, $t - 4]] as [$cx, $cy]) { // trois grands repères
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $t && $y >= 0 && $y < $t) {
                        $d = max(abs($dx), abs($dy));
                        $this->fixer($x, $y, $d !== 2 && $d !== 4);
                    }
                }
            }
        }
        $pos = $this->positionsAlignement();
        $n = count($pos);
        foreach ($pos as $i => $cx) {
            foreach ($pos as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue; // place des grands repères
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->fixer($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->dessinerFormat(0); // réserve la place, réécrit après le choix du masque
        if ($this->version >= 7) {
            $reste = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $reste = ($reste << 1) ^ (($reste >> 11) * 0x1F25);
            }
            $bits = $this->version << 12 | $reste;
            for ($i = 0; $i < 18; $i++) {
                $noir = (($bits >> $i) & 1) === 1;
                $a = $t - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->fixer($a, $b, $noir);
                $this->fixer($b, $a, $noir);
            }
        }
    }

    private function positionsAlignement(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $n = intdiv($this->version, 7) + 2;
        $pas = $this->version === 32 ? 26 : intdiv($this->version * 4 + $n * 2 + 1, $n * 2 - 2) * 2;
        $positions = [6];
        for ($i = $n - 2; $i >= 0; $i--) {
            $positions[] = $this->taille - 7 - $i * $pas;
        }
        return $positions;
    }

    private function dessinerFormat(int $masque): void
    {
        $reste = $masque; // niveau M = 00
        for ($i = 0; $i < 10; $i++) {
            $reste = ($reste << 1) ^ (($reste >> 9) * 0x537);
        }
        $bits = ($masque << 10 | $reste) ^ 0x5412;
        $bit = fn (int $i): bool => (($bits >> $i) & 1) === 1;
        $t = $this->taille;
        for ($i = 0; $i <= 5; $i++) {
            $this->fixer(8, $i, $bit($i));
        }
        $this->fixer(8, 7, $bit(6));
        $this->fixer(8, 8, $bit(7));
        $this->fixer(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->fixer(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->fixer($t - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->fixer(8, $t - 15 + $i, $bit($i));
        }
        $this->fixer(8, $t - 8, true);
    }

    // Remplissage en zigzag, deux colonnes à la fois, de droite à gauche
    private function placerDonnees(array $octets): void
    {
        $i = 0;
        $total = count($octets) * 8;
        for ($droite = $this->taille - 1; $droite >= 1; $droite -= 2) {
            if ($droite === 6) {
                $droite = 5;
            }
            for ($v = 0; $v < $this->taille; $v++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $droite - $j;
                    $y = (($droite + 1) & 2) === 0 ? $this->taille - 1 - $v : $v;
                    if (!$this->reserves[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($octets[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function appliquerMasque(int $masque): void
    {
        for ($y = 0; $y < $this->taille; $y++) {
            for ($x = 0; $x < $this->taille; $x++) {
                if ($this->reserves[$y][$x]) {
                    continue;
                }
                $inverser = match ($masque) {
                    0 => ($x + $y) % 2,
                    1 => $y % 2,
                    2 => $x % 3,
                    3 => ($x + $y) % 3,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2,
                    5 => $x * $y % 2 + $x * $y % 3,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2,
                    7 => (($x + $y) % 2 + $x * $y % 3) % 2,
                } === 0;
                if ($inverser) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    // Plus le score est bas, plus le code est facile à lire (4 règles de la norme)
    private function penalite(): int
    {
        $t = $this->taille;
        $lignes = array_map(fn ($l) => implode('', array_map(fn ($m) => $m ? '1' : '0', $l)), $this->modules);
        $colonnes = [];
        for ($x = 0; $x < $t; $x++) {
            $colonnes[] = implode('', array_map(fn ($l) => $l[$x], $lignes));
        }
        $score = 0;
        foreach (array_merge($lignes, $colonnes) as $suite) {
            preg_match_all('/0{5,}|1{5,}/', $suite, $m);
            foreach ($m[0] as $serie) {
                $score += strlen($serie) - 2;
            }
            $score += 40 * preg_match_all('/(?=00001011101|10111010000)/', '0000' . $suite . '0000');
        }
        for ($y = 0; $y < $t - 1; $y++) {
            for ($x = 0; $x < $t - 1; $x++) {
                $c = $lignes[$y][$x];
                if ($c === $lignes[$y][$x + 1] && $c === $lignes[$y + 1][$x] && $c === $lignes[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        $noirs = substr_count(implode('', $lignes), '1');
        return $score + 10 * (int) floor(abs($noirs * 20 - $t * $t * 10) / ($t * $t));
    }
}
