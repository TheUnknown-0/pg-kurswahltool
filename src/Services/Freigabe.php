<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Freischalten einer abgegebenen Wahl. Ist die Frist abgelaufen und sperrt sie Änderungen, bekommt der Schüler
 * zugleich eine Nachfrist, sonst wäre er sofort wieder gesperrt.
 */
final class Freigabe
{
    public static function fristGesperrt(Database $db): bool
    {
        $d = new Deadline($db);

        return $d->expired() && $d->settings()['mode'] !== 'hint';
    }

    /** Ende der Nachfrist aus dem Formularfeld; leer = in drei Tagen um 23:59. false = ungültig */
    public static function bis(string $raw): int|false
    {
        $raw = trim($raw);

        return $raw !== '' ? strtotime($raw) : strtotime('+3 days 23:59');
    }

    /**
     * @param int|null $ts Ende der Nachfrist (nur bei gesperrter Frist); in der Vergangenheit = Nachfrist beenden
     * @return string Meldung für Admin und Verlauf
     */
    public static function apply(Database $db, int $userId, string $actor, ?int $ts): string
    {
        $db->run('UPDATE selections SET submitted_at = NULL WHERE user_id = ?', [$userId]);
        $msg = 'Wahl wieder freigeschaltet. Der Schüler kann sie ändern und erneut abgeben.';
        if ($ts !== null) {
            $until = $ts > time() ? date('Y-m-d H:i:s', $ts) : null;
            (new Deadline($db))->extend($userId, $until);
            $msg = $until !== null ? 'Freigeschaltet mit Nachfrist bis ' . date('d.m.Y H:i', $ts) . ' Uhr.' : 'Nachfrist beendet.';
        }
        (new Verlauf($db))->freigabe($userId, $actor, $msg);

        return $msg;
    }
}
