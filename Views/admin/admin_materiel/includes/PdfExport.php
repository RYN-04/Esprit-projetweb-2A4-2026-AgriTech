<?php
declare(strict_types=1);

// Export PDF sans bibliothèque : un document PDF 1.4 (A4 paysage) écrit à la main.
// Polices standard Helvetica / Helvetica-Bold (encodage WinAnsi : les accents français passent),
// titre, lignes d'information, tableau (en-tête répété sur chaque page, lignes alternées, ligne de total),
// pied de page « Page x / y ». Le texte trop long pour une colonne est coupé avec « … ».
//
// Mêmes paramètres que XlsxExport::send() : $columns = [['label', 'type' => text|int|money, 'width'], ...]
class PdfExport
{
    private const PAGE_W = 842.0;  // A4 paysage, en points
    private const PAGE_H = 595.0;
    private const MARGIN = 36.0;
    private const ROW_H = 17.0;
    private const FONT = 8.5;
    private const PAD = 5.0;

    // Largeurs Helvetica (1/1000 em) des caractères 32 à 126
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    public static function send(string $filename, string $title, array $meta, array $columns, array $rows, ?array $totals = null): void
    {
        $pdf = self::build($title, $meta, $columns, $rows, $totals);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store');
        echo $pdf;
    }

    // ------------------------------------------------------------------ mise en page

    public static function build(string $title, array $meta, array $columns, array $rows, ?array $totals = null): string
    {
        $usable = self::PAGE_W - 2 * self::MARGIN;
        $sum = array_sum(array_map(fn ($c) => (float) ($c['width'] ?? 15), $columns));
        $widths = array_map(fn ($c) => $usable * (float) ($c['width'] ?? 15) / $sum, $columns);

        // Hauteur disponible pour les lignes : la 1re page porte aussi le titre et les informations
        $top = self::PAGE_H - self::MARGIN;
        $bottom = self::MARGIN + 22; // place du pied de page
        $headerBlock = 26 + count($meta) * 13 + 12;
        $firstCapacity = (int) floor(($top - $headerBlock - self::ROW_H - $bottom) / self::ROW_H);
        $otherCapacity = (int) floor(($top - self::ROW_H - $bottom) / self::ROW_H);

        $lines = $rows;
        if ($totals !== null) {
            $lines[] = ['__total' => true] + $totals;
        }
        $pages = [array_splice($lines, 0, max(1, $firstCapacity))];
        while (count($lines) > 0) {
            $pages[] = array_splice($lines, 0, max(1, $otherCapacity));
        }

        $streams = [];
        $nbPages = count($pages);
        foreach ($pages as $p => $pageRows) {
            $s = '';
            $y = $top;
            if ($p === 0) {
                $s .= self::text(self::MARGIN, $y - 16, $title, 16, true, [0.157, 0.212, 0.094]);
                $y -= 26;
                foreach ($meta as $line) {
                    $s .= self::text(self::MARGIN, $y - 9, $line, 9, false, [0.373, 0.4, 0.314]);
                    $y -= 13;
                }
                $y -= 12;
            }
            // en-tête du tableau
            $s .= self::rect(self::MARGIN, $y - self::ROW_H, $usable, self::ROW_H, [0.376, 0.424, 0.22]);
            $x = self::MARGIN;
            foreach ($columns as $i => $c) {
                $s .= self::cellText($x, $y, $widths[$i], $c['label'], $c['type'] !== 'text', true, [1, 1, 1]);
                $x += $widths[$i];
            }
            $y -= self::ROW_H;

            foreach ($pageRows as $n => $row) {
                $isTotal = isset($row['__total']);
                if ($isTotal) {
                    $s .= self::rect(self::MARGIN, $y - self::ROW_H, $usable, self::ROW_H, [0.918, 0.91, 0.871]);
                    $s .= self::line(self::MARGIN, $y, self::MARGIN + $usable, $y, [0.376, 0.424, 0.22]);
                } elseif ($n % 2 === 1) {
                    $s .= self::rect(self::MARGIN, $y - self::ROW_H, $usable, self::ROW_H, [0.961, 0.953, 0.922]);
                }
                $x = self::MARGIN;
                foreach ($columns as $i => $c) {
                    $value = $row[$i] ?? '';
                    $s .= self::cellText($x, $y, $widths[$i], self::format($value, $c['type']), $c['type'] !== 'text', $isTotal, [0.149, 0.196, 0.22]);
                    $x += $widths[$i];
                }
                $y -= self::ROW_H;
            }
            if (count($rows) === 0 && $p === 0) {
                $s .= self::text(self::MARGIN + self::PAD, $y - 12, 'Aucune donnée ne correspond aux filtres.', self::FONT, false, [0.373, 0.4, 0.314]);
            }

            // pied de page
            $s .= self::line(self::MARGIN, self::MARGIN + 14, self::PAGE_W - self::MARGIN, self::MARGIN + 14, [0.855, 0.843, 0.804]);
            $s .= self::text(self::MARGIN, self::MARGIN, 'AgriTech — ' . $title, 8, false, [0.373, 0.4, 0.314]);
            $pageLabel = 'Page ' . ($p + 1) . ' / ' . $nbPages;
            $s .= self::text(self::PAGE_W - self::MARGIN - self::textWidth(self::encode($pageLabel), 8, false), self::MARGIN, $pageLabel, 8, false, [0.373, 0.4, 0.314]);
            $streams[] = $s;
        }
        return self::assemble($streams);
    }

    private static function format($value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if ($type === 'money') {
            return number_format((float) $value, 2, ',', ' ') . ' TND';
        }
        if ($type === 'int') {
            return number_format((float) $value, 0, ',', ' ');
        }
        return (string) $value;
    }

    // ------------------------------------------------------------------ dessin

    private static function color(array $rgb, bool $fill): string
    {
        return sprintf('%.3F %.3F %.3F %s ', $rgb[0], $rgb[1], $rgb[2], $fill ? 'rg' : 'RG');
    }

    protected static function rect(float $x, float $y, float $w, float $h, array $rgb): string
    {
        return 'q ' . self::color($rgb, true) . sprintf('%.2F %.2F %.2F %.2F re f Q', $x, $y, $w, $h) . "\n";
    }

    protected static function line(float $x1, float $y1, float $x2, float $y2, array $rgb): string
    {
        return 'q 0.6 w ' . self::color($rgb, false) . sprintf('%.2F %.2F m %.2F %.2F l S Q', $x1, $y1, $x2, $y2) . "\n";
    }

    protected static function text(float $x, float $y, string $utf8, float $size, bool $bold, array $rgb): string
    {
        return 'BT ' . self::color($rgb, true) . '/' . ($bold ? 'F2' : 'F1') . sprintf(' %.2F Tf %.2F %.2F Td (', $size, $x, $y)
             . self::escape(self::encode($utf8)) . ") Tj ET\n";
    }

    // Texte dans une cellule : coupé avec « … » s'il est trop long, aligné à droite pour les nombres
    private static function cellText(float $x, float $yTop, float $width, string $utf8, bool $right, bool $bold, array $rgb): string
    {
        $room = $width - 2 * self::PAD;
        $txt = self::encode($utf8);
        if (self::textWidth($txt, self::FONT, $bold) > $room) {
            $ellipsis = "\x85";
            while ($txt !== '' && self::textWidth($txt . $ellipsis, self::FONT, $bold) > $room) {
                $txt = substr($txt, 0, -1);
            }
            $txt = rtrim($txt) . $ellipsis;
        }
        $tx = $right ? $x + $width - self::PAD - self::textWidth($txt, self::FONT, $bold) : $x + self::PAD;
        $ty = $yTop - self::ROW_H + 5.5;
        return 'BT ' . self::color($rgb, true) . '/' . ($bold ? 'F2' : 'F1') . sprintf(' %.2F Tf %.2F %.2F Td (', self::FONT, $tx, $ty)
             . self::escape($txt) . ") Tj ET\n";
    }

    // UTF-8 -> Windows-1252 (encodage WinAnsi des polices standard)
    protected static function encode(string $utf8): string
    {
        $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $utf8);
        return $out === false ? preg_replace('/[^\x20-\x7E]/', '?', $utf8) : $out;
    }

    private static function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }

    protected static function textWidth(string $cp1252, float $size, bool $bold): float
    {
        $units = 0;
        $len = strlen($cp1252);
        for ($i = 0; $i < $len; $i++) {
            $o = ord($cp1252[$i]);
            if ($o >= 32 && $o <= 126) {
                $units += self::WIDTHS[$o - 32];
            } elseif ($o === 0x85) {
                $units += 1000;
            } elseif (in_array($o, [0x91, 0x92], true)) {
                $units += 222;
            } elseif ($o === 0xA0) {
                $units += 278;
            } else {
                $units += 556; // lettres accentuées, « », ×…
            }
        }
        return $units * $size / 1000 * ($bold ? 1.08 : 1.0);
    }

    // ------------------------------------------------------------------ fichier PDF

    protected static function assemble(array $streams, float $w = self::PAGE_W, float $h = self::PAGE_H, string $title = 'Export AgriTech'): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        $next = 5;
        foreach ($streams as $stream) {
            $pageId = $next++;
            $contentId = $next++;
            $kids[] = $pageId . ' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $w . ' ' . $h . ']'
                . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $data = gzcompress($stream);
            $objects[$contentId] = '<< /Length ' . strlen($data) . ' /Filter /FlateDecode >>' . "\nstream\n" . $data . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objects[$next] = '<< /Producer (AgriTech) /Title (' . self::escape(self::encode($title)) . ') /CreationDate (D:' . date('YmdHis') . ') >>';
        $info = $next;
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 " . $count . "\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= "trailer\n<< /Size " . $count . ' /Root 1 0 R /Info ' . $info . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}
