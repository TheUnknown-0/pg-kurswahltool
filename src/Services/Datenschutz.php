<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Datenschutzseite: Den Text schreibt die Schule selbst (einfacher Text), dazu ein Link zum Impressum der Schule.
 */
final class Datenschutz
{
    public const MAX_TEXT = 15000;

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{text: string, impressum: string} */
    public function settings(): array
    {
        $rows = $this->db->fetchAll("SELECT name, value FROM settings WHERE name IN ('ds_text', 'ds_impressum')");
        $s = array_column($rows, 'value', 'name');

        return ['text' => (string) ($s['ds_text'] ?? ''), 'impressum' => (string) ($s['ds_impressum'] ?? '')];
    }

    public function save(string $text, string $impressum): void
    {
        $text = trim(str_replace("\r\n", "\n", $text));
        foreach (['ds_text' => mb_substr($text, 0, self::MAX_TEXT), 'ds_impressum' => mb_substr(trim($impressum), 0, 500)] as $name => $value) {
            $this->db->run(
                'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
                [$name, $value],
            );
        }
    }

    /**
     * Text der Schule als HTML: Leerzeile trennt Absätze, eine Zeile mit „## “ am Anfang eines Absatzes wird Überschrift,
     * Zeilen mit „- “ werden Aufzählung, http(s)-Adressen werden Links. Alles andere wird maskiert.
     */
    public static function html(string $text): string
    {
        $out = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $text))) as $block) {
            $lines = array_map('trim', explode("\n", trim($block)));
            if (str_starts_with($lines[0], '## ')) {
                $out .= '<h2>' . self::inline(substr(array_shift($lines), 3)) . "</h2>\n";
            }
            if ($lines === []) {
                continue;
            }
            if (array_filter($lines, static fn (string $l): bool => !str_starts_with($l, '- ')) === []) {
                $out .= '<ul>' . implode('', array_map(static fn (string $l): string => '<li>' . self::inline(substr($l, 2)) . '</li>', $lines)) . "</ul>\n";
            } else {
                $out .= '<p>' . implode('<br>', array_map(self::inline(...), $lines)) . "</p>\n";
            }
        }

        return $out;
    }

    private static function inline(string $s): string
    {
        $s = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return (string) preg_replace('#\bhttps?://[^\s<]+[^\s<.,;:!?)\]]#i', '<a href="$0" rel="noopener">$0</a>', $s);
    }

    /** Nur http(s)-Links zulassen. */
    public static function validUrl(string $url): bool
    {
        return $url === '' || (filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1);
    }
}
