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
        return $this->expired() && $this->settings()['mode'] === 'login' && !$this->hasExtension($userId);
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
     * @return array{deadline: ?string, mode: string, expired: bool, extendedUntil: ?string, submittedAt: ?string, locked: bool}
     */
    public function stateFor(int $userId): array
    {
        $s = $this->settings();
        $expired = $this->expired();
        $until = $this->db->fetchValue('SELECT extended_until FROM users WHERE id = ?', [$userId]);
        if ($expired && $until !== null && strtotime((string) $until) > time()) {
            $expired = false;
        }
        $submitted = $this->db->fetchValue('SELECT submitted_at FROM selections WHERE user_id = ?', [$userId]);

        return [
            'deadline' => $s['deadline'],
            'mode' => $s['mode'],
            'expired' => $expired,
            'extendedUntil' => $until !== null && strtotime((string) $until) > time() ? $until : null,
            'submittedAt' => $submitted,
            'locked' => $submitted !== null || ($expired && $s['mode'] !== 'hint'),
        ];
    }
}
