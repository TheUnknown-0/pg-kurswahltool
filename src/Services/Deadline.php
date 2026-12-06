<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Abgabefrist und Sperre der Wahl.
 *
 * Der Admin stellt Datum und Verhalten nach Fristende ein:
 *   readonly – Schüler können sich anmelden und ansehen, aber nichts mehr ändern
 *   login    – Schüler können sich nicht mehr anmelden
 *   hint     – nur Hinweis, Änderungen bleiben möglich
 * Eine abgegebene Wahl ist immer gesperrt, bis der Admin sie wieder freischaltet. Beim Freischalten nach
 * Fristende bekommt der Schüler eine eigene Nachfrist (users.extended_until), sonst wäre er sofort wieder gesperrt.
 * Vorführkonten haben ihre eigene Frist und ihr eigenes Verhalten (users.demo_profile), unabhängig von der Schule.
 */
final class Deadline
{
    public const MODES = [
        'readonly' => 'Nur noch ansehen (keine Änderungen)',
        'login' => 'Anmeldung für Schüler gesperrt',
        'hint' => 'Nur Hinweis, Änderungen bleiben möglich',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{deadline: ?string, mode: string} */
    public function settings(): array
    {
        $rows = $this->db->fetchAll("SELECT name, value FROM settings WHERE name IN ('deadline', 'deadline_mode')");
        $s = array_column($rows, 'value', 'name');
        $mode = $s['deadline_mode'] ?? 'readonly';

        return [
            'deadline' => ($s['deadline'] ?? '') !== '' ? $s['deadline'] : null,
            'mode' => isset(self::MODES[$mode]) ? $mode : 'readonly',
        ];
    }

    public function save(?string $deadline, string $mode): void
    {
        foreach (['deadline' => $deadline ?? '', 'deadline_mode' => $mode] as $name => $value) {
            $this->db->run(
                'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
                [$name, $value],
            );
        }
    }

    public function expired(): bool
    {
        $d = $this->settings()['deadline'];

        return $d !== null && strtotime($d) <= time();
    }

    /** Ist die Anmeldung für diesen Schüler gesperrt (Frist abgelaufen, Modus „login“, keine Nachfrist)? */
    public function loginBlocked(int $userId): bool
    {
        $s = $this->settingsFor($userId);

        return self::isExpired($s['deadline']) && $s['mode'] === 'login' && !$this->hasExtension($userId);
    }

    /**
     * Frist und Verhalten, die für dieses Konto gelten: bei Vorführkonten die eigenen, sonst die der Schule.
     *
     * @return array{deadline: ?string, mode: string}
     */
    public function settingsFor(int $userId): array
    {
        $row = $this->db->fetchOne('SELECT role, demo_profile FROM users WHERE id = ?', [$userId]);
        if (($row['role'] ?? '') !== 'demo') {
            return $this->settings();
        }
        $p = json_decode((string) $row['demo_profile'], true) ?: [];
        $mode = (string) ($p['modus'] ?? 'readonly');

        return [
            'deadline' => ($p['frist'] ?? '') !== '' ? (string) $p['frist'] : null,
            'mode' => isset(self::MODES[$mode]) ? $mode : 'readonly',
        ];
    }

    private static function isExpired(?string $deadline): bool
    {
        return $deadline !== null && strtotime($deadline) <= time();
    }

    /** Läuft für den Schüler noch eine Nachfrist? */
    public function hasExtension(int $userId): bool
    {
        return (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM users WHERE id = ? AND extended_until IS NOT NULL AND extended_until > NOW()',
            [$userId],
        ) > 0;
    }

    /** Nachfrist setzen (null: keine). */
    public function extend(int $userId, ?string $until): void
    {
        $this->db->run('UPDATE users SET extended_until = ? WHERE id = ?', [$until, $userId]);
    }

    /**
     * Sperrzustand für einen Schüler.
     *
     * @return array{deadline: ?string, mode: string, expired: bool, extendedUntil: ?string, submittedAt: ?string, archived: ?string, locked: bool}
     */
    public function stateFor(int $userId): array
    {
        $s = $this->settingsFor($userId);
        $expired = self::isExpired($s['deadline']);
        $until = $this->db->fetchValue('SELECT extended_until FROM users WHERE id = ?', [$userId]);
        if ($expired && $until !== null && strtotime((string) $until) > time()) {
            $expired = false;
        }
        $submitted = $this->db->fetchValue('SELECT submitted_at FROM selections WHERE user_id = ?', [$userId]);
        // Archivierter Jahrgang (nach dem Abitur): nur noch ansehen
        $archived = Jahrgangsarchiv::forUser($this->db, $userId);

        return [
            'deadline' => $s['deadline'],
            'mode' => $s['mode'],
            'expired' => $expired,
            'extendedUntil' => $until !== null && strtotime((string) $until) > time() ? $until : null,
            'submittedAt' => $submitted,
            'archived' => $archived,
            'locked' => $submitted !== null || $archived !== null || ($expired && $s['mode'] !== 'hint'),
        ];
    }
}
