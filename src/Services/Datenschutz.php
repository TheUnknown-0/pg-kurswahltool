<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Angaben der Schule für die Datenschutzseite: verantwortliche Stelle mit Kontakt (Freitext) und ein Link zum
 * Impressum der Schule. Den übrigen Text erzeugt die Anwendung selbst aus dem, was sie tatsächlich speichert.
 */
final class Datenschutz
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{verantwortlich: string, impressum: string} */
    public function settings(): array
    {
        $rows = $this->db->fetchAll("SELECT name, value FROM settings WHERE name IN ('ds_verantwortlich', 'ds_impressum')");
        $s = array_column($rows, 'value', 'name');

        return ['verantwortlich' => (string) ($s['ds_verantwortlich'] ?? ''), 'impressum' => (string) ($s['ds_impressum'] ?? '')];
    }

    public function save(string $verantwortlich, string $impressum): void
    {
        foreach (['ds_verantwortlich' => mb_substr(trim($verantwortlich), 0, 3000), 'ds_impressum' => mb_substr(trim($impressum), 0, 500)] as $name => $value) {
            $this->db->run(
                'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
                [$name, $value],
            );
        }
    }

    /** Nur http(s)-Links zulassen. */
    public static function validUrl(string $url): bool
    {
        return $url === '' || (filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1);
    }
}
