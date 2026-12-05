<?php

namespace App\Libraries;

/** CSV, Excel and PDF downloads for the same report rows. No extra packages. */
class ReportFile
{
    public static function send($response, string $format, string $slug, string $title, string $subtitle, array $headers, array $rows)
    {
        $format = in_array($format, ['xlsx', 'pdf'], true) ? $format : 'csv';
        $file   = 'healthberry_' . preg_replace('/[^a-z0-9_]+/i', '', $slug) . '_' . date('Ymd');
        $grid   = [];
        foreach ($rows as $r) {
            $grid[] = array_map(static fn ($v) => (string) $v, array_values($r));
        }

        if ($format === 'xlsx') {
            return $response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.xlsx"')
                ->setBody(self::xlsx($title, $subtitle, $headers, $grid));
        }
        if ($format === 'pdf') {
            return $response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.pdf"')
                ->setBody(self::pdf($title, $subtitle, $headers, $grid));
        }

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($grid as $r) {
            fputcsv($out, $r);
        }
        rewind($out);

        return $response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.csv"')
            ->setBody(stream_get_contents($out));
    }

    private static function xlsx(string $title, string $subtitle, array $headers, array $rows): string
    {
        $sheet = [];
        $sheet[] = self::xRow(1, [$title]);
        $sheet[] = self::xRow(2, [$subtitle]);
        $sheet[] = self::xRow(4, $headers, true);
        $n = 5;
        foreach ($rows as $r) {
            $sheet[] = self::xRow($n, $r);
            $n++;
        }
        $cols = '';
        $width = max(1, count($headers));
        for ($i = 1; $i <= $width; $i++) {
            $cols .= '<col min="' . $i . '" max="' . $i . '" width="22" customWidth="1"/>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>' . $cols . '</cols><sheetData>' . implode('', $sheet) . '</sheetData></worksheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'hbx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF178A45"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '</styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bin;
    }

    private static function xRow(int $n, array $cells, bool $head = false): string
    {
        $out = '<row r="' . $n . '">';
        foreach (array_values($cells) as $i => $v) {
            $ref = self::col($i) . $n;
            $v   = (string) $v;
            if (! $head && $v !== '' && is_numeric($v) && ! preg_match('/^0\d/', $v)) {
                $out .= '<c r="' . $ref . '"><v>' . $v . '</v></c>';
            } else {
                $out .= '<c r="' . $ref . '" t="inlineStr"' . ($head ? ' s="1"' : '') . '><is><t xml:space="preserve">'
                    . htmlspecialchars($v, ENT_XML1) . '</t></is></c>';
            }
        }
        return $out . '</row>';
    }

    private static function col(int $i): string
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $s = chr(65 + (($i - 1) % 26)) . $s;
            $i = intdiv($i - 1, 26);
        }

        return $s;
    }

    private static function pdf(string $title, string $subtitle, array $headers, array $rows): string
    {
        $pageW = 841.89;
        $pageH = 595.28;
        $margin = 28.0;
        $nCols = max(1, count($headers));
        $colW = ($pageW - 2 * $margin) / $nCols;
        $rowH = 16.0;
        $streams = [];
        $ops = '';
        $y = 0.0;

        $header = function () use (&$ops, &$y, $pageH, $margin, $title, $subtitle, $headers, $colW, $rowH, $pageW) {
            $ops = '';
            $y = $pageH - $margin;
            $ops .= self::pdfText($margin, $y - 12, 14, $title, true);
            $y -= 22;
            $ops .= self::pdfText($margin, $y - 9, 9, $subtitle, false);
            $y -= 20;
            self::pdfBand($ops, $margin, $y - $rowH, $pageW - 2 * $margin, $rowH, '0.09 0.54 0.27');
            $x = $margin + 3;
            foreach ($headers as $h) {
                $ops .= self::pdfText($x, $y - 11, 8, self::fit((string) $h, $colW - 6, 8), true, '1 1 1');
                $x += $colW;
            }
            $y -= $rowH;
        };
        $header();

        $i = 0;
        foreach ($rows as $r) {
            if ($y - $rowH < $margin) {
                $streams[] = $ops;
                $header();
            }
            if ($i % 2 === 0) {
                self::pdfBand($ops, $margin, $y - $rowH, $pageW - 2 * $margin, $rowH, '0.95 0.97 0.96');
            }
            $x = $margin + 3;
            foreach ($headers as $c => $_) {
                $ops .= self::pdfText($x, $y - 11, 8, self::fit((string) ($r[$c] ?? ''), $colW - 6, 8), false);
                $x += $colW;
            }
            $y -= $rowH;
            $i++;
        }
        if ($rows === []) {
            $ops .= self::pdfText($margin, $y - 16, 9, 'No records for this period.', false);
        }
        $streams[] = $ops;

        return self::pdfDoc($streams, $pageW, $pageH);
    }

    private static function pdfBand(string &$ops, float $x, float $y, float $w, float $h, string $rgb): void
    {
        $ops .= $rgb . " rg {$x} {$y} {$w} {$h} re f\n";
    }

    private static function pdfText(float $x, float $y, float $size, string $text, bool $bold, string $rgb = '0.12 0.14 0.13'): string
    {
        $font = $bold ? 'F2' : 'F1';

        return "BT {$rgb} rg /{$font} {$size} Tf 1 0 0 1 {$x} {$y} Tm " . self::pdfStr($text) . " Tj ET\n";
    }

    private static function fit(string $text, float $width, float $size): string
    {
        $text = trim(str_replace(["\r", "\n", "\t"], ' ', $text));
        $max  = max(1, (int) floor($width / ($size * 0.48)));
        if (strlen($text) <= $max) {
            return $text;
        }

        return substr($text, 0, max(1, $max - 3)) . '...';
    }

    private static function pdfStr(string $s): string
    {
        $s = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $s);

        return '(' . $s . ')';
    }

    private static function pdfDoc(array $streams, float $w, float $h): string
    {
        $n = count($streams);
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $id = 4;
        $pageIds = [];
        $contents = [];
        for ($i = 0; $i < $n; $i++) {
            $pageIds[] = $id;
            $kids[] = $id . ' 0 R';
            $contents[$id + 1] = $streams[$i];
            $id += 2;
        }
        $objects[2] = '<< /Type /Pages /Count ' . $n . ' /Kids [' . implode(' ', $kids) . '] >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $fontBold = $id;
        $objects[$fontBold] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        foreach ($pageIds as $i => $pid) {
            $cid = $pid + 1;
            $objects[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $w . ' ' . $h . '] /Contents ' . $cid . ' 0 R /Resources << /Font << /F1 3 0 R /F2 ' . $fontBold . ' 0 R >> >> >>';
            $objects[$cid] = 'STREAM:' . $contents[$cid];
        }
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            if (str_starts_with($body, 'STREAM:')) {
                $stream = substr($body, 7);
                $pdf .= $num . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
            } else {
                $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
            }
        }
        $xref = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $size; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
