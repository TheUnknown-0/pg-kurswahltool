<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Verlauf einer Wahl: jede Abgabe mit Stand und Prüfcode, jede Freischaltung und jede Änderung durch die Schule.
 * Das normale Speichern des Schülers landet nicht hier (das passiert bei jeder Änderung).
 */
final class Verlauf
{
    /** Änderungen desselben Admins innerhalb dieser Zeit bilden einen Eintrag (der Planer speichert laufend). */
    private const ADMIN_MERGE_MINUTES = 30;

    public const EVENTS = ['abgabe' => 'Abgabe', 'freigabe' => 'Freigeschaltet', 'admin' => 'Geändert durch die Schule'];

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Prüfcode einer Abgabe: kurze Prüfsumme über Konto, Stand und Zeitpunkt. Der Schüler kann ihn vorzeigen,
     * die Schule findet denselben Code im Verlauf. Zwei verschiedene Stände bekommen praktisch nie denselben Code.
     */
    public static function code(string $login, int $version, string $state, string $submittedAt): string
    {
        $h = strtoupper(substr(hash('sha256', "{$login}\n{$version}\n{$submittedAt}\n{$state}"), 0, 10));

        return substr($h, 0, 5) . '-' . substr($h, 5);
    }

    /** Abgabe festhalten; liefert den Prüfcode. */
    public function abgabe(int $userId, string $login): string
    {
        $s = $this->db->fetchOne('SELECT state, summary, version, submitted_at FROM selections WHERE user_id = ?', [$userId]);
        $code = self::code($login, (int) $s['version'], (string) $s['state'], (string) $s['submitted_at']);
        $this->db->run(
            "INSERT INTO selection_history (user_id, event, actor, version, state, summary, code) VALUES (?, 'abgabe', ?, ?, ?, ?, ?)",
            [$userId, $login, (int) $s['version'], $s['state'], $s['summary'], $code],
        );

        return $code;
    }

    public function freigabe(int $userId, string $admin, string $details = ''): void
    {
        $this->db->run(
            "INSERT INTO selection_history (user_id, event, actor, details) VALUES (?, 'freigabe', ?, ?)",
            [$userId, $admin, mb_substr($details, 0, 500)],
        );
    }

    /**
     * Änderung durch einen Admin. Speichert der Planer mehrmals hintereinander, wird der letzte Eintrag desselben
     * Admins fortgeschrieben. Rückgabe: true, wenn ein neuer Eintrag entstanden ist (dann ins Admin-Protokoll).
     */
    public function admin(int $userId, string $admin): bool
    {
        $s = $this->db->fetchOne('SELECT state, summary, version FROM selections WHERE user_id = ?', [$userId]);
        $last = $this->db->fetchOne('SELECT id, event, actor, created_at FROM selection_history WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        if ($last !== null && $last['event'] === 'admin' && $last['actor'] === $admin
            && strtotime((string) $last['created_at']) > time() - self::ADMIN_MERGE_MINUTES * 60) {
            $this->db->run(
                'UPDATE selection_history SET version = ?, state = ?, summary = ?, created_at = CURRENT_TIMESTAMP WHERE id = ?',
                [(int) $s['version'], $s['state'], $s['summary'], (int) $last['id']],
            );

            return false;
        }
        $this->db->run(
            "INSERT INTO selection_history (user_id, event, actor, version, state, summary) VALUES (?, 'admin', ?, ?, ?, ?)",
            [$userId, $admin, (int) $s['version'], $s['state'], $s['summary']],
        );

        return true;
    }

    /** @return list<array<string, mixed>> neueste zuerst */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT id, event, actor, version, summary, code, details, created_at FROM selection_history WHERE user_id = ? ORDER BY id DESC',
            [$userId],
        );
    }

    /** @return array<string, mixed>|null */
    public function entry(int $userId, int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM selection_history WHERE user_id = ? AND id = ?', [$userId, $id]);
    }

    /** Letzte Abgabe (für Bestätigung und Anzeige im Planer) */
    public function letzteAbgabe(int $userId): ?array
    {
        return $this->db->fetchOne("SELECT * FROM selection_history WHERE user_id = ? AND event = 'abgabe' ORDER BY id DESC LIMIT 1", [$userId]);
    }

    /** Zeitpunkt der letzten Änderung durch die Schule, falls sie der letzte Eintrag ist (Hinweis im Planer) */
    public function letzteSchulAenderung(int $userId): ?string
    {
        $r = $this->db->fetchOne('SELECT event, created_at FROM selection_history WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);

        return $r !== null && $r['event'] === 'admin' ? (string) $r['created_at'] : null;
    }
}
