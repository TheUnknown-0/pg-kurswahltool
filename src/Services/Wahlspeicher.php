<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;

/**
 * Speichert den Planer-Stand eines Kontos mit Versionsprüfung. Gemeinsam für den Schüler selbst und für
 * Änderungen durch die Schule: Hat inzwischen jemand anderes gespeichert, kommt 409 mit dem aktuellen Stand zurück.
 */
final class Wahlspeicher
{
    public const MAX_STATE_BYTES = 128 * 1024;

    /** @return array{state: array, summary: ?array, version: int, force: bool} */
    public static function readBody(): array
    {
        $raw = (string) file_get_contents('php://input');
        if (strlen($raw) > self::MAX_STATE_BYTES) {
            throw new HttpException(400, 'Die Wahl ist zu groß.');
        }
        $body = json_decode($raw, true);
        if (!is_array($body) || !is_array($body['state'] ?? null) || !is_int($body['version'] ?? null)) {
            throw new HttpException(400);
        }

        return ['state' => $body['state'], 'summary' => is_array($body['summary'] ?? null) ? $body['summary'] : null,
            'version' => $body['version'], 'force' => ($body['force'] ?? false) === true];
    }

    /**
     * @param array{state: array, summary: ?array, version: int, force: bool} $b
     * @return array<string, mixed> Antwort für den Planer
     */
    public static function save(Database $db, int $userId, array $b): array
    {
        $state = json_encode($b['state'], JSON_UNESCAPED_UNICODE);
        $summary = $b['summary'] !== null ? json_encode($b['summary'], JSON_UNESCAPED_UNICODE) : null;

        return $db->transaction(static function () use ($db, $userId, $state, $summary, $b): array {
            $cur = $db->fetchOne('SELECT state, version, updated_at FROM selections WHERE user_id = ? FOR UPDATE', [$userId]);
            $curVersion = $cur === null ? 0 : (int) $cur['version'];
            if (!$b['force'] && $curVersion !== $b['version']) {
                http_response_code(409);

                return ['success' => false, 'conflict' => true, 'version' => $curVersion,
                    'state' => $cur === null ? null : json_decode((string) $cur['state'], true), 'savedAt' => $cur['updated_at'] ?? null];
            }
            $next = $curVersion + 1;
            $db->run(
                'INSERT INTO selections (user_id, state, version, summary) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE state = VALUES(state), version = VALUES(version), summary = VALUES(summary), updated_at = CURRENT_TIMESTAMP',
                [$userId, $state, $next, $summary],
            );

            return ['success' => true, 'version' => $next,
                'savedAt' => $db->fetchValue('SELECT updated_at FROM selections WHERE user_id = ?', [$userId])];
        });
    }
}
