<?php

namespace App\School;

class TimetablePdf
{
    /**
     * @param  array{days: list<string>, hours: list<array{time: string, break: bool}>, cells: array<string, array<string, list<array{text: string, state: ?string}>}>}  $grid
     */
    public static function make(array $grid): string
    {
        $hours = $grid['hours'];
        $left = 22.0;
        $dayWidth = 78.0;
        $columnWidth = 80.0;
        $rowHeight = 78.0;
        $top = 530.0;
        $ops = [
            'BT',
            '/F1 14 Tf',
            '1 0 0 1 22 562 Tm',
            '(Timetable) Tj',
            'ET',
            '0.6 w',
        ];

        foreach ($grid['days'] as $index => $day) {
            $y = $top - (($index + 1) * $rowHeight);
            self::cell($ops, $left, $y, $dayWidth, $rowHeight, false, [$day], 10);
            foreach ($hours as $column => $hour) {
                $entries = $grid['cells'][$day][$hour['time']] ?? [];
                $lines = [];
                if ($hour['break']) {
                    $lines = ['Break'];
                }
                foreach ($entries as $entry) {
                    $label = $entry['text'];
                    if (! empty($entry['state'])) {
                        $label .= ' ('.$entry['state'].')';
                    }
                    foreach (self::wrap($label, 16) as $line) {
                        $lines[] = $line;
                    }
                }
                self::cell($ops, $left + $dayWidth + ($column * $columnWidth), $y, $columnWidth, $rowHeight, $hour['break'], array_slice($lines, 0, 6), 8);
            }
        }

        $headerY = $top;
        self::cell($ops, $left, $headerY, $dayWidth, 28, true, [''], 9);
        foreach ($hours as $column => $hour) {
            self::cell($ops, $left + $dayWidth + ($column * $columnWidth), $headerY, $columnWidth, 28, $hour['break'], [$hour['break'] ? 'Break' : $hour['time']], 9);
        }

        $stream = implode("\n", $ops);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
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

    /**
     * @param  list<string>  $ops
     * @param  list<string>  $lines
     */
    private static function cell(array &$ops, float $x, float $y, float $width, float $height, bool $shade, array $lines, int $size): void
    {
        if ($shade) {
            $ops[] = '0.93 g';
            $ops[] = sprintf('%.2F %.2F %.2F %.2F re f', $x, $y, $width, $height);
            $ops[] = '0 g';
        }
        $ops[] = sprintf('%.2F %.2F %.2F %.2F re S', $x, $y, $width, $height);
        if ($lines === [] || $lines === ['']) {
            return;
        }
        $ops[] = 'BT';
        $ops[] = '/F1 '.$size.' Tf';
        $baseline = $y + $height - $size - 4;
        foreach ($lines as $line) {
            $ops[] = sprintf('1 0 0 1 %.2F %.2F Tm', $x + 3, $baseline);
            $ops[] = '('.self::latin($line).') Tj';
            $baseline -= $size + 2;
        }
        $ops[] = 'ET';
    }

    /**
     * @return list<string>
     */
    private static function wrap(string $text, int $width): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $next = $line === '' ? $word : $line.' '.$word;
            if (strlen($next) > $width && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $next;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private static function latin(string $value): string
    {
        $value = str_replace(["\\", '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $value);
        $clean = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);

        return $clean === false ? (preg_replace('/[^\x20-\x7E]/', '', $value) ?? '') : $clean;
    }
}
