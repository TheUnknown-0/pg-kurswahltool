<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Löscht alte Protokolle und eingelesene Import-Dateien (Datenschutz: nichts länger aufheben als nötig).
 * Der Worker ruft run() einmal täglich auf.
 *
 *   - Import- und Admin-Protokoll: älter als LOG_RETENTION_DAYS (Standard 365 Tage)
 *   - Dateien in import/verarbeitet und import/fehler: älter als IMPORT_RETENTION_DAYS (Standard 30 Tage);
 *     die PDFs selbst liegen dann längst in der Datenbank
 *   - Fehlversuche bei der Anmeldung: älter als ein Tag
 *   - anonymes Feedback: Verbindung zum Konto nach LOG_RETENTION_DAYS gelöscht (solange nicht aufgedeckt)
 */
final class Loeschfristen
{
    private const KEY = 'loeschfristen_am';

    /** @param array{log_days: int, import_days: int} $config */
    public function __construct(private readonly Database $db, private readonly array $config, private readonly string $importDir)
    {
    }

    /** Heute schon gelaufen? */
    public function due(): bool
    {
        return $this->db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::KEY]) !== date('Y-m-d');
    }

    /** @return array{import_log: int, admin_log: int, dateien: int} */
    public function run(): array
    {
        $days = max(30, $this->config['log_days']);
        $r = [
            'import_log' => $this->db->run('DELETE FROM import_log WHERE created_at < (NOW() - INTERVAL ? DAY)', [$days])->rowCount(),
            'admin_log' => $this->db->run('DELETE FROM admin_log WHERE created_at < (NOW() - INTERVAL ? DAY)', [$days])->rowCount(),
            'dateien' => 0,
        ];
        $this->db->run('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        (new Feedback($this->db))->loeseAnonymeKonten($days);
        $limit = time() - max(1, $this->config['import_days']) * 86400;
        foreach (['verarbeitet', 'fehler'] as $sub) {
            foreach (glob($this->importDir . '/' . $sub . '/*') ?: [] as $f) {
                if (is_file($f) && (int) filemtime($f) < $limit && @unlink($f)) {
                    $r['dateien']++;
                }
            }
        }
        $this->db->run(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [self::KEY, date('Y-m-d')],
        );

        return $r;
    }
}
