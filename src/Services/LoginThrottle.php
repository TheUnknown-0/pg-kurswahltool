<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Rate-Limiting für Logins.
 *
 * Eine Schule sitzt hinter einer einzigen öffentlichen IP, und am Morgen der Kurswahl melden sich viele
 * Schüler:innen gleichzeitig an. Deshalb gibt es drei getrennte Zähler (je 5 Minuten):
 *
 *   - je Konto UND IP hart (10 Fehlversuche): gegen gezieltes Durchprobieren eines Kontos. Wer sich von
 *     einem anderen Rechner aus anmeldet, ist davon nicht betroffen; so kann niemand ein fremdes Konto
 *     durch absichtliche Fehlversuche aussperren.
 *   - je Konto über alle IPs weich: ab 10 Fehlversuchen wird jede Antwort spürbar verzögert (bis 3 s),
 *     ab 100 wird gesperrt. Das bremst verteilte Angriffe, ohne den echten Schüler zu blockieren.
 *   - je IP weit (150 Fehlversuche): fängt automatisierte Angriffe ab, liegt aber weit über dem, was
 *     eine ganze Schule im Normalbetrieb erzeugt.
 */
final class LoginThrottle
{
    private const MAX_PER_USER_IP = 10;

    private const SLOW_PER_USER = 10;

    private const MAX_PER_USER = 100;

    private const MAX_PER_IP = 150;

    private const WINDOW_MINUTES = 5;

    public function __construct(private readonly Database $db)
    {
    }

    /** Ist der Login für dieses Konto von dieser IP aus gesperrt? */
    public function isBlocked(string $username, string $ip): bool
    {
        return $this->count('username = ? AND ip_address = ?', [$username, $ip]) >= self::MAX_PER_USER_IP
            || $this->count('username = ?', [$username]) >= self::MAX_PER_USER
            || $this->count('ip_address = ?', [$ip]) >= self::MAX_PER_IP;
    }

    /** Verzögerung in Millisekunden vor der Prüfung, wenn das Konto auffällig viele Fehlversuche hat. */
    public function delayMs(string $username): int
    {
        $n = $this->count('username = ?', [$username]) - self::SLOW_PER_USER;

        return $n < 0 ? 0 : min(3000, 250 * ($n + 1));
    }

    public function recordFailure(string $username, string $ip): void
    {
        $this->db->run(
            'INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)',
            [$username, $ip],
        );
        // Gelegentliches Aufräumen alter Einträge
        if (random_int(1, 50) === 1) {
            $this->db->run('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        }
    }

    /**
     * Räumt nach erfolgreichem Login die Fehlversuche des Kontos ab, bewusst NUR die des Kontos:
     * Würde hier auch die IP geleert, könnte ein beliebiges gültiges Konto den Schutz für alle anderen
     * Konten derselben IP aufheben.
     */
    public function clear(string $username): void
    {
        $this->db->run('DELETE FROM login_attempts WHERE username = ?', [$username]);
    }

    /** @param list<string> $params */
    private function count(string $where, array $params): int
    {
        return (int) $this->db->fetchValue(
            "SELECT COUNT(*) FROM login_attempts
             WHERE {$where} AND attempted_at > (NOW() - INTERVAL " . self::WINDOW_MINUTES . ' MINUTE)',
            $params,
        );
    }
}
