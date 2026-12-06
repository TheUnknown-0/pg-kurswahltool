<?php

declare(strict_types=1);

namespace App\Services;

/** Hilfen für Downloads: Dateinamen im Header und sichere CSV-Zellen. */
final class Download
{
    /** Content-Disposition mit ASCII-Ersatz und UTF-8-Dateiname (RFC 6266) */
    public static function attachment(string $filename): string
    {
        $filename = str_replace(['"', "\r", "\n", '\\', '/'], '', $filename);
        $ascii = (string) preg_replace('/[^\x20-\x7E]/', '_', $filename);

        return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($filename);
    }

    /**
     * Zelle für CSV-Exporte. Teile der Kurzfassung kommen aus dem Browser des Schülers: Beginnt ein Wert
     * mit =, +, -, @, Tab oder Wagenrücklauf, würde Excel ihn als Formel ausführen. Ein Apostroph davor macht ihn zu Text.
     */
    public static function csvCell(mixed $v): string
    {
        $s = is_scalar($v) ? (string) $v : '';

        return preg_match('/^[=+\-@\t\r]/', $s) === 1 ? "'" . $s : $s;
    }

    /** CSV aus Zeilen (UTF-8 mit BOM, Semikolon) */
    public static function csv(array $rows): string
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $r) {
            fputcsv($out, array_map(self::csvCell(...), $r), ';', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }
}
