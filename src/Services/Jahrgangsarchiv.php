<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;

/**
 * Archivierte Abiturjahrgänge (nach dem Abitur): Wahlen, Pflichtkurse und Kursangebot sind eingefroren.
 * Schüler und Schule können die Wahlen nur noch ansehen, exportieren und als Bestätigung herunterladen.
 * Gespeichert als JSON-Liste in der Einstellung "jahrgang_archiv".
 */
final class Jahrgangsarchiv
{
    private const KEY = 'jahrgang_archiv';

    /** @return list<string> */
    public static function all(Database $db): array
    {
        $list = json_decode((string) ($db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::KEY]) ?? '[]'), true);

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    public static function isArchived(Database $db, string $jahrgang): bool
    {
        return $jahrgang !== '' && in_array($jahrgang, self::all($db), true);
    }

    /** Archivierter Jahrgang des Schülers (über seine Schul-PDF) oder null */
    public static function forUser(Database $db, int $userId): ?string
    {
        $archiv = self::all($db);
        if ($archiv === []) {
            return null;
        }
        $jg = $db->fetchValue('SELECT jahrgang FROM school_pdfs WHERE user_id = ? AND active = 1', [$userId]);

        return $jg !== null && in_array((string) $jg, $archiv, true) ? (string) $jg : null;
    }

    /** Bricht ab, wenn die Wahl des Schülers zu einem archivierten Jahrgang gehört */
    public static function assertOffen(Database $db, int $userId): void
    {
        $jg = self::forUser($db, $userId);
        if ($jg !== null) {
            throw new HttpException(423, "{$jg} ist archiviert. Die Wahl kann nur noch angesehen werden.");
        }
    }

    public static function set(Database $db, string $jahrgang, bool $archiviert): void
    {
        $list = array_values(array_diff(self::all($db), [$jahrgang]));
        if ($archiviert) {
            $list[] = $jahrgang;
        }
        sort($list, SORT_NATURAL);
        $db->run(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [self::KEY, json_encode($list, JSON_UNESCAPED_UNICODE)],
        );
    }

    /**
     * SQL-Bedingung "Schüler gehört zu keinem archivierten Jahrgang" für eine Abfrage mit users u.
     *
     * @return array{0: string, 1: list<string>}
     */
    public static function nichtArchiviertSql(Database $db): array
    {
        $archiv = self::all($db);
        if ($archiv === []) {
            return ['1 = 1', []];
        }

        return [
            'NOT EXISTS (SELECT 1 FROM school_pdfs ap WHERE ap.user_id = u.id AND ap.active = 1 AND ap.jahrgang IN (' . implode(', ', array_fill(0, count($archiv), '?')) . '))',
            $archiv,
        ];
    }
}
