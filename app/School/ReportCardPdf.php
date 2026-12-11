<?php

namespace App\School;

class ReportCardPdf
{
    /**
     * @param  array{name: string, years: list<array{year: string, class: string, rows: list<array{0: string, 1: string, 2: string}>}>}  $card
     */
    public static function make(array $card): string
    {
        $ops = ['BT'];
        $y = 800;
        $ops[] = self::line(18, 50, $y, 'Report card');
        $y -= 28;
        $ops[] = self::line(12, 50, $y, $card['name']);
        $y -= 24;
        if ($card['years'] === []) {
            $ops[] = self::line(11, 50, $y, '-');
        }
        foreach ($card['years'] as $year) {
            if ($y < 80) {
                break;
            }
            $ops[] = self::line(13, 50, $y, $year['year'].' - '.$year['class']);
            $y -= 20;
            foreach ($year['rows'] as $row) {
                if ($y < 50) {
                    break;
                }
                $ops[] = self::line(11, 64, $y, $row[0].'    '.$row[1].'    '.$row[2]);
                $y -= 16;
            }
            $y -= 10;
        }
        $ops[] = 'ET';
        $stream = implode("\n", $ops);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private static function line(int $size, int $x, int $y, string $text): string
    {
        return "/F1 {$size} Tf\n1 0 0 1 {$x} {$y} Tm\n(".self::latin($text).') Tj';
    }

    private static function latin(string $value): string
    {
        $value = str_replace(["\\", '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $value);
        $clean = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);

        return $clean === false ? (preg_replace('/[^\x20-\x7E]/', '', $value) ?? '') : $clean;
    }
}
