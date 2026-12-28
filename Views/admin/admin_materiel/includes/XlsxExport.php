<?php
declare(strict_types=1);

// Export Excel (.xlsx) sans bibliothèque : un classeur Office Open XML minimal construit avec ZipArchive.
// Une feuille : titre, lignes d'information (date, filtres), en-tête en gras (filtre automatique, volet figé),
// lignes de données, ligne de total. Les nombres restent des nombres (prix au format « 1 200,00 TND »).
//
// $columns : [['label' => 'Prix', 'type' => 'text'|'int'|'money', 'width' => 14], ...]
// $rows    : [[valeur, valeur, ...], ...] dans l'ordre des colonnes ; $totals : une ligne (ou null)
class XlsxExport
{
    // index des styles dans styles.xml (cellXfs)
    private const STYLE_TEXT = 0;
    private const STYLE_HEADER = 1;
    private const STYLE_MONEY = 2;
    private const STYLE_INT = 3;
    private const STYLE_TITLE = 4;
    private const STYLE_META = 5;
    private const STYLE_TOTAL = 6;
    private const STYLE_TOTAL_MONEY = 7;

    public static function send(string $filename, string $title, array $meta, array $columns, array $rows, ?array $totals = null): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Impossible de créer le fichier Excel.');
        }
        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($title));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($title, $meta, $columns, $rows, $totals));
        $zip->close();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-store');
        readfile($tmp);
        unlink($tmp);
    }

    private static function esc(string $value): string
    {
        // supprime les caractères de contrôle interdits en XML
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    // Nom de colonne Excel : 0 -> A, 25 -> Z, 26 -> AA
    private static function col(int $index): string
    {
        $name = '';
        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $name = chr(65 + ($n - 1) % 26) . $name;
        }
        return $name;
    }

    private static function cell(int $col, int $row, $value, string $type, int $style): string
    {
        $ref = self::col($col) . $row;
        if ($value === null || $value === '') {
            return '<c r="' . $ref . '" s="' . $style . '"/>';
        }
        if ($type === 'int' || $type === 'money') {
            return '<c r="' . $ref . '" s="' . $style . '"><v>' . (0 + $value) . '</v></c>';
        }
        // une valeur qui commence par = + - @ reste du texte (jamais interprétée comme formule)
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . self::esc((string) $value) . '</t></is></c>';
    }

    private static function sheet(string $title, array $meta, array $columns, array $rows, ?array $totals): string
    {
        $nbCols = count($columns);
        $last = self::col($nbCols - 1);
        $xml = [];
        $r = 1;

        $xml[] = '<row r="' . $r . '" ht="22" customHeight="1">' . self::cell(0, $r, $title, 'text', self::STYLE_TITLE) . '</row>';
        foreach ($meta as $line) {
            $r++;
            $xml[] = '<row r="' . $r . '">' . self::cell(0, $r, $line, 'text', self::STYLE_META) . '</row>';
        }
        $r += 2; // une ligne vide
        $headerRow = $r;
        $cells = '';
        foreach ($columns as $i => $c) {
            $cells .= self::cell($i, $r, $c['label'], 'text', self::STYLE_HEADER);
        }
        $xml[] = '<row r="' . $r . '">' . $cells . '</row>';

        foreach ($rows as $row) {
            $r++;
            $cells = '';
            foreach ($columns as $i => $c) {
                $style = $c['type'] === 'money' ? self::STYLE_MONEY : ($c['type'] === 'int' ? self::STYLE_INT : self::STYLE_TEXT);
                $cells .= self::cell($i, $r, $row[$i] ?? '', $c['type'], $style);
            }
            $xml[] = '<row r="' . $r . '">' . $cells . '</row>';
        }
        $lastDataRow = $r;

        if ($totals !== null) {
            $r++;
            $cells = '';
            foreach ($columns as $i => $c) {
                $style = $c['type'] === 'money' ? self::STYLE_TOTAL_MONEY : self::STYLE_TOTAL;
                $cells .= self::cell($i, $r, $totals[$i] ?? '', $c['type'], $style);
            }
            $xml[] = '<row r="' . $r . '">' . $cells . '</row>';
        }

        $cols = '';
        foreach ($columns as $i => $c) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) ($c['width'] ?? 15) . '" customWidth="1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>' . $cols . '</cols>'
            . '<sheetData>' . implode('', $xml) . '</sheetData>'
            . '<autoFilter ref="A' . $headerRow . ':' . $last . max($headerRow, $lastDataRow) . '"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00 &quot;TND&quot;"/></numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF283618"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF5F6650"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF606C38"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAE8DE"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border/><border><top style="thin"><color rgb="FF606C38"/></top></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="3" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function workbook(string $title): string
    {
        // nom de feuille : 31 caractères max, sans \ / ? * [ ] :
        $sheetName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $title) ?? 'Export', 0, 31);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::esc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }
}
